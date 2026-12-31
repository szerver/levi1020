"""Szirony – bőráruk procedurális 3D modelljei (Blender / bpy). Méretek deciméterben."""
import bpy, math, random
from mathutils import Vector, Matrix
PI = math.pi

# ---------- anyagok ----------
BOR = {  # név: (alap, sötét folt)
 'konyak': ((0.40,0.135,0.036),(0.23,0.062,0.015)),
 'bordo':  ((0.135,0.010,0.016),(0.060,0.004,0.008)),
 'fekete': ((0.016,0.014,0.014),(0.007,0.006,0.006)),
 'oliva':  ((0.085,0.090,0.028),(0.040,0.044,0.013)),
 'homok':  ((0.56,0.37,0.21),(0.40,0.235,0.12)),
}
def mat_bor(szin, simple=False, kind='kulso'):
    n=f'bor_{szin}_{kind}_{simple}'
    if n in bpy.data.materials: return bpy.data.materials[n]
    m=bpy.data.materials.new(n); m.use_nodes=True
    nt=m.node_tree; b=nt.nodes['Principled BSDF']; L=nt.links.new
    a,d=BOR[szin]
    if kind=='el': a=tuple(x*.38 for x in a); d=tuple(x*.5 for x in a)
    if kind=='belso': a=tuple(min(1,x*1.15+.03) for x in a)
    b.inputs['Base Color'].default_value=(*a,1)
    b.inputs['Roughness'].default_value=.46 if kind!='belso' else .85
    b.inputs['Specular IOR Level'].default_value=.42
    if simple: return m
    tc=nt.nodes.new('ShaderNodeTexCoord')
    # nagy léptékű tónusjáték
    n1=nt.nodes.new('ShaderNodeTexNoise'); n1.inputs['Scale'].default_value=1.5; n1.inputs['Detail'].default_value=7; n1.inputs['Roughness'].default_value=.62
    r=nt.nodes.new('ShaderNodeMapRange'); r.inputs[1].default_value=.38; r.inputs[2].default_value=.72
    mx=nt.nodes.new('ShaderNodeMix'); mx.data_type='RGBA'
    mx.inputs[6].default_value=(*a,1); mx.inputs[7].default_value=(*d,1)
    L(tc.outputs['Object'],n1.inputs['Vector']); L(n1.outputs[0],r.inputs[0])
    sc=nt.nodes.new('ShaderNodeMath'); sc.operation='MULTIPLY'; sc.inputs[1].default_value=.55
    L(r.outputs[0],sc.inputs[0]); L(sc.outputs[0],mx.inputs[0]); L(mx.outputs[2],b.inputs['Base Color'])
    # barka (finom szemcse)
    nz=nt.nodes.new('ShaderNodeTexNoise'); nz.inputs['Scale'].default_value=9; nz.inputs['Detail'].default_value=3
    add=nt.nodes.new('ShaderNodeVectorMath'); add.operation='MULTIPLY_ADD'; add.inputs[1].default_value=(.05,.05,.05)
    L(tc.outputs['Object'],nz.inputs['Vector']); L(nz.outputs[1],add.inputs[0]); L(tc.outputs['Object'],add.inputs[2])
    v=nt.nodes.new('ShaderNodeTexVoronoi'); v.feature='SMOOTH_F1'; v.inputs['Scale'].default_value=48; v.inputs['Smoothness'].default_value=.35
    L(add.outputs[0],v.inputs['Vector'])
    v2=nt.nodes.new('ShaderNodeTexNoise'); v2.inputs['Scale'].default_value=130; v2.inputs['Detail'].default_value=4
    L(tc.outputs['Object'],v2.inputs['Vector'])
    s=nt.nodes.new('ShaderNodeMath'); s.operation='MULTIPLY_ADD'; s.inputs[1].default_value=.35
    L(v2.outputs[0],s.inputs[0]); L(v.outputs['Distance'],s.inputs[2])
    bp=nt.nodes.new('ShaderNodeBump'); bp.inputs['Strength'].default_value=.32; bp.inputs['Distance'].default_value=.008; bp.invert=True
    L(s.outputs[0],bp.inputs['Height']); L(bp.outputs[0],b.inputs['Normal'])
    rr=nt.nodes.new('ShaderNodeMapRange'); rr.inputs[3].default_value=.36; rr.inputs[4].default_value=.58
    L(n1.outputs[0],rr.inputs[0]); L(rr.outputs[0],b.inputs['Roughness'])
    return m
def mat_sima(n,c,rough,metal=0,sheen=0):
    if n in bpy.data.materials: return bpy.data.materials[n]
    m=bpy.data.materials.new(n); m.use_nodes=True; b=m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value=(*c,1); b.inputs['Roughness'].default_value=rough; b.inputs['Metallic'].default_value=metal
    return m
def rez(): return mat_sima('rez',(.78,.52,.22),.2,1)
CERNA={'konyak':(.80,.62,.38),'bordo':(.52,.20,.16),'fekete':(.30,.27,.24),'oliva':(.62,.56,.34),'homok':(.90,.82,.68)}
def cerna(sz): return mat_sima('cerna_'+sz,CERNA[sz],.65)

# ---------- segédek ----------
class Ctx:
    def __init__(s,szin,simple=False): s.szin=szin; s.simple=simple; s.objs=[]; s.st=1.0
    def m(s,k='kulso'): return mat_bor(s.szin,s.simple,k)
def add_mesh(c,name,V,F,mats,smooth=True,uv=None):
    me=bpy.data.meshes.new(name); me.from_pydata([tuple(v) for v in V],[],F); me.validate()
    o=bpy.data.objects.new(name,me); bpy.context.collection.objects.link(o)
    for m in mats: me.materials.append(m)
    if uv:
        l=me.uv_layers.new(name='UV')
        for lp in me.loops: l.data[lp.index].uv=uv[lp.vertex_index]
    if smooth: me.polygons.foreach_set('use_smooth',[True]*len(me.polygons))
    c.objs.append(o); return o
def catmull(P,n=14,closed=False):
    P=[Vector(p) for p in P]; out=[]; N=len(P)
    for i in range(N if closed else N-1):
        g=lambda k:P[k%N] if closed else P[max(0,min(N-1,k))]
        a,b,cc,d=g(i-1),g(i),g(i+1),g(i+2)
        for j in range(n):
            t=j/n; out.append(.5*((2*b)+(cc-a)*t+(2*a-5*b+4*cc-d)*t*t+(-a+3*b-3*cc+d)*t**3))
    if not closed: out.append(P[-1])
    return out
def resample(P,d):
    out=[P[0].copy()]; rem=d
    for a,b in zip(P,P[1:]):
        L=(b-a).length; pos=0
        while L-pos>=rem: pos+=rem; out.append(a.lerp(b,pos/L)); rem=d
        rem-=L-pos
    return out
def szij(c,P,w,t,up,closed=False,mats=None,oltes=True,name='szij'):
    """Lapos bőrszíj egy görbe mentén; up(i,tan)->szélesség iránya."""
    n=len(P); V=[];F=[];uv=[]; L=0; prof=[(-1,-.6),(-.94,-1),(.94,-1),(1,-.6),(1,.6),(.94,1),(-.94,1),(-1,.6)]
    fr=[]
    for i,p in enumerate(P):
        a=P[(i-1)%n] if closed or i>0 else p; b=P[(i+1)%n] if closed or i<n-1 else p
        T=(b-a).normalized(); W=up(i/(n-1),T) if callable(up) else Vector(up); W=(W-T*W.dot(T)).normalized(); N=T.cross(W)
        fr.append((p,W,N,T)); L+=(p-P[i-1]).length if i else 0
        for x,y in prof: V.append(p+W*x*w/2+N*y*t/2); uv.append((x*w/2,L))
    K=8
    for i in range(n if closed else n-1):
        for k in range(K):
            j=(i+1)%n; F.append((i*K+k,i*K+(k+1)%K,j*K+(k+1)%K,j*K+k))
    if not closed: F+= [tuple(range(K))[::-1], tuple((n-1)*K+k for k in range(K))]
    o=add_mesh(c,name,V,F,mats or [c.m()],uv=uv)
    o.data.set_sharp_from_angle(angle=math.radians(35))
    if oltes:
        for side in (-1,1):
            for f in (-1,1):
                oltesek(c,[(p+W*side*(w/2-.045)+N*f*(t/2+.002),N*f) for p,W,N,T in fr],closed)
    return o
STI={}
def oltesek(c,pn,closed=False,h=.058,gap=.03,r=.0085):
    h*=c.st;gap*=c.st;r*=c.st
    """Varrás: kis kapszulák a pontsor mentén."""
    if closed: pn=pn+[pn[0]]
    P=[p for p,_ in pn]; tot=sum((b-a).length for a,b in zip(P,P[1:]))
    if tot<.1: return
    n=max(1,int(tot/(h+gap))); step=tot/n; k=5 if c.simple else 7; rings=((-.5,.25),(-.36,.95),(.36,.95),(.5,.25))
    V=[];F=[]; i=0; acc=0
    for s in range(n):
        t=(s+.5)*step
        while i<len(P)-2 and acc+(P[i+1]-P[i]).length<t: acc+=(P[i+1]-P[i]).length; i+=1
        l=(P[i+1]-P[i]).length or 1e-6; u=(t-acc)/l; p=P[i].lerp(P[i+1],u); T=(P[i+1]-P[i]).normalized(); N=pn[i][1].normalized(); B=T.cross(N)
        T=(T+B*.10).normalized(); b0=len(V)
        for x,rr in rings:
            for q in range(k):
                a=2*PI*q/k; V.append(p+T*x*h+(B*math.cos(a)*1.15+N*math.sin(a)*.9)*r*rr)
        for g in range(3):
            for q in range(k): F.append((b0+g*k+q,b0+g*k+(q+1)%k,b0+(g+1)*k+(q+1)%k,b0+(g+1)*k+q))
        F+= [tuple(b0+q for q in range(k))[::-1],tuple(b0+3*k+q for q in range(k))]
    add_mesh(c,'oltes',V,F,[cerna(c.szin)])
def cso(c,P,r,mat,closed=False,k=12,name='cso'):
    n=len(P);V=[];F=[];prev=None
    for i,p in enumerate(P):
        a=P[(i-1)%n] if closed or i>0 else p; b=P[(i+1)%n] if closed or i<n-1 else p
        T=(b-a).normalized()
        if prev is None: prev=T.orthogonal().normalized()
        U=(prev-T*prev.dot(T)).normalized(); prev=U; W=T.cross(U)
        rr=r(i/(n-1)) if callable(r) else r
        for q in range(k): V.append(p+(U*math.cos(2*PI*q/k)+W*math.sin(2*PI*q/k))*rr)
    for i in range(n if closed else n-1):
        j=(i+1)%n
        off=0
        if closed and j==0:  # elcsavarodás kiegyenlítése
            v0=V[i*k]; off=min(range(k),key=lambda q:(V[q]-v0).length)
        for q in range(k): F.append((i*k+q,i*k+(q+1)%k,j*k+(q+1+off)%k,j*k+(q+off)%k))
    if not closed: F+=[tuple(range(k))[::-1],tuple((n-1)*k+q for q in range(k))]
    return add_mesh(c,name,V,F,[mat])
def gyuru(c,center,rx,ry,r,X,Y,mat=None,sq=2.0):
    X=Vector(X).normalized();Y=Vector(Y).normalized();P=[]
    for i in range(48):
        a=2*PI*i/48; ca,sa=math.cos(a),math.sin(a)
        P.append(Vector(center)+X*rx*math.copysign(abs(ca)**(2/sq),ca)+Y*ry*math.copysign(abs(sa)**(2/sq),sa))
    return cso(c,P,r,mat or rez(),True,name='gyuru')
def szegecs(c,p,N,r=.055):
    N=Vector(N).normalized();U=N.orthogonal().normalized();W=N.cross(U);V=[];F=[];k=20
    pr=[(1,0),(1,.25),(.9,.42),(.6,.56),(.25,.62)]
    for a,h in pr:
        for q in range(k): V.append(Vector(p)+(U*math.cos(2*PI*q/k)+W*math.sin(2*PI*q/k))*r*a+N*h*r)
    for g in range(4):
        for q in range(k):F.append((g*k+q,g*k+(q+1)%k,(g+1)*k+(q+1)%k,(g+1)*k+q))
    F.append(tuple(4*k+q for q in range(k)))
    add_mesh(c,'szegecs',V,F,[rez()])
def doboz(c,center,size,mat,bev=.03,rot=None,name='doboz'):
    bpy.ops.mesh.primitive_cube_add(size=1); o=bpy.context.object; o.name=name
    o.data.transform(Matrix.Diagonal((*size,1)))
    m=o.modifiers.new('b','BEVEL'); m.width=bev; m.segments=4
    if rot is not None: o.data.transform(rot.to_4x4())
    o.location=center; o.data.materials.append(mat); o.data.polygons.foreach_set('use_smooth',[True]*len(o.data.polygons)); c.objs.append(o); return o

# ---------- lekerekített alaprajz (szimmetrikus x-ben) ----------
def rrect(w0,w1,s0,s1,r0,r1,n=10):
    """félszélesség-minták (s, félsz) s0->s1 között, r0/r1 sarokrádiusz, w0->w1 félszélesség"""
    out=[]
    lin=lambda s:w0+(w1-w0)*(s-s0)/(s1-s0)
    if r0>0:
        for i in range(n):
            a=PI/2*i/n; s=s0+r0*(1-math.cos(a)); out.append((s,lin(s)-r0*(1-math.sin(a))))
    a0,a1=s0+max(r0,0),s1-max(r1,0); m=max(2,int((a1-a0)/.07))
    for i in range(m+1): s=a0+(a1-a0)*i/m; out.append((s,lin(s)))
    if r1>0:
        for i in range(1,n+1):
            a=PI/2*i/n; s=s1-r1*(1-math.sin(a)); out.append((s,lin(s)-r1*(1-math.cos(a))))
    return out
def panel(c,rows,f,t,mats=None,nx=36,inset=.06,oltes=(1,),name='panel',edges='all'):
    """rows: (s,félsz) ; f(x,s)->pont ; t: vastagság kifelé. Varrás a perem mentén."""
    def nrm(x,s):
        e=.004; a=f(x+e,s)-f(x-e,s); b=f(x,s+e)-f(x,s-e); n=a.cross(b); return n.normalized() if n.length>1e-12 else Vector((0,-1,0))
    V=[];F=[];uv=[];R=len(rows);C=nx+1; e=min(t*.42,.02)
    layers=[(0,e),(e*.3,e*.3),(e,0),(t-e,0),(t-e*.3,e*.3),(t,e)]
    # felső + alsó felület és lekerekített perem
    def pt(x,s,h): return f(x,s)+nrm(x,s)*h
    ids={}
    for li,h in ((0,0),(1,t)):
        for i,(s,w) in enumerate(rows):
            for j in range(C):
                x=w*(-1+2*j/nx); 
                x*= (w-e)/w if w>e else 1
                ss=s
                if i==0: ss=s+e
                if i==R-1: ss=s-e
                ids[li,i,j]=len(V); V.append(pt(x,ss,h)); uv.append((x,s))
    for i in range(R-1):
        for j in range(nx):
            q=[ids[1,i,j],ids[1,i,j+1],ids[1,i+1,j+1],ids[1,i+1,j]]; F.append(tuple(q))
            q=[ids[0,i,j],ids[0,i+1,j],ids[0,i+1,j+1],ids[0,i,j+1]]; F.append(tuple(q))
    per=[(0,j) for j in range(C)]+[(i,nx) for i in range(1,R)]+[(R-1,j) for j in range(nx-1,-1,-1)]+[(i,0) for i in range(R-2,0,-1)]
    K=len(per); base=[]
    for h in (t*.2,t*.8):
        b=len(V); base.append(b)
        for i,j in per:
            s,w=rows[i]; V.append(pt(w*(-1+2*j/nx),s,h)); uv.append((w*(-1+2*j/nx),s))
    top=[ids[1,i,j] for i,j in per]; bot=[ids[0,i,j] for i,j in per]
    ring=[bot,[base[0]+k for k in range(K)],[base[1]+k for k in range(K)],top]; nf=len(F)
    for g in range(3):
        for k in range(K): F.append((ring[g][k],ring[g][(k+1)%K],ring[g+1][(k+1)%K],ring[g+1][k]))
    o=add_mesh(c,name,V,F,mats or [c.m(),c.m('el')],uv=uv)
    if len(o.data.polygons)==len(F):
        for k in range(nf,len(F)): o.data.polygons[k].material_index=1
    o.data.set_sharp_from_angle(angle=math.radians(50))
    if inset>1: return o
    # varrás: a peremgörbe befelé tolva
    pts=[Vector((rows[i][1]*(-1+2*j/nx),rows[i][0])) for i,j in per]
    pts=[p for k,p in enumerate(pts) if (p-pts[k-1]).length>1e-5]
    pts=resample(pts+[pts[0]],.03)
    M=len(pts); line=[]
    for k in range(M):
        T=(pts[(k+2)%M]-pts[k-2]).normalized(); n=Vector((-T.y,T.x)); line.append(pts[k]+n*inset)
    line=[p for p in line if min((p-q).length for q in pts)>inset*.86]
    smin,smax=rows[0][0],rows[-1][0]
    segs=[line]
    if edges!='all': # csak s>edges varrás
        k0=next((k for k in range(len(line)) if line[k].y>edges and line[k-1].y<=edges),0); line=line[k0:]+line[:k0]; segs=[[p for p in line if p.y>edges]]
    for sg in segs:
        if len(sg)>2: oltesek(c,[(pt(p.x,p.y,t+.001),nrm(p.x,p.y)) for p in sg],edges=='all')
    return o

def test_nyomat(c,P,size,N,U,text='SZIRONY'):
    """Aranyozott felirat"""
    cu=bpy.data.curves.new('felirat','FONT'); cu.body=text; cu.size=size; cu.align_x='CENTER'; cu.align_y='CENTER'; cu.extrude=.002; cu.space_character=1.25
    import os
    fp=os.path.join(os.path.dirname(os.path.abspath(__file__)),'betu.ttf')
    if os.path.exists(fp): cu.font=bpy.data.fonts.load(fp,check_existing=True)
    o=bpy.data.objects.new('felirat',cu); bpy.context.collection.objects.link(o)
    N=Vector(N).normalized();X=Vector(U).normalized();Y=N.cross(X)
    o.matrix_world=Matrix.Translation(Vector(P))@Matrix((X,Y,N)).transposed().to_4x4()
    cu.materials.append(mat_sima('arany',(.85,.60,.28),.28,1)); c.objs.append(o)

# ---------- puha test: elöl-hátul domború lap + oldalfal ----------
def test(c,outline,depth,bulge,nr=16,flat=.0,topopen=False,name='test'):
    """outline: zárt pontsor (x,z), depth(p)->félmélység a peremnél, bulge: domborítás"""
    n=len(outline); cx=sum(p.x for p in outline)/n; cz=sum(p.y for p in outline)/n; C=Vector((cx,cz))
    prof=[]
    for i in range(nr+1):
        u=i/nr; prof.append((u,1-u**3.0))
    V=[];F=[];uv=[]
    def ring(sgn,u,h):
        b=len(V)
        for p in outline:
            q=C+(p-C)*u; hx=max(abs(k.x) for k in outline); hz=max(k.y for k in outline)/2; h=max(0,1-abs(q.x/hx)**2.6)*max(0,1-abs((q.y-hz)/hz)**2.6); V.append(Vector((q.x,sgn*(depth(q)+bulge*h),q.y))); uv.append((q.x,q.y+ (5 if sgn>0 else 0)))
        return b
    for sgn in (-1,1):
        R=[ring(sgn,u*.965 if u<1 else .965,h) for u,h in prof[1:]]
        # lekerekítés a perem felé
        R+= [ring(sgn,.985,-.0)]; e=R[-1]
        for k in range(n): V[e+k].y=sgn*(depth(outline[k])-.02)
        R+=[ring(sgn,1.0,0)]; e=R[-1]
        for k in range(n): V[e+k].y=sgn*(depth(outline[k])-.075)
        cen=len(V); V.append(Vector((cx,sgn*(depth(C)+bulge),cz))); uv.append((cx,cz))
        for k in range(n):
            t=(cen,R[0]+(k+1)%n,R[0]+k); F.append(t if sgn<0 else t[::-1])
        for a,b in zip(R,R[1:]):
            for k in range(n):
                q=(a+k,a+(k+1)%n,b+(k+1)%n,b+k); F.append(q if sgn<0 else q[::-1])
        if sgn<0: last=R[-1]
        else:
            m=10; prev=last
            for g in range(1,m):
                t=g/m; b=len(V)
                for k,p in enumerate(outline):
                    d=depth(p)-.075; q=C+(p-C)*(1-.035*math.sin(PI*t)); V.append(Vector((q.x,-d+2*d*t,q.y))); uv.append((-d+2*d*t+9,k*.05))
                for k in range(n): F.append((prev+k,prev+(k+1)%n,b+(k+1)%n,b+k))
                prev=b
            for k in range(n): F.append((prev+k,prev+(k+1)%n,R[-1]+(k+1)%n,R[-1]+k))
    return add_mesh(c,name,V,F,[c.m()],uv=uv)
def szegely(c,outline,depth,r=.032):
    """Keder a varrásél mentén + varrás"""
    for sgn in (-1,1):
        P=[Vector((p.x*1.004,sgn*(depth(p)-.05),p.y)) for p in outline]
        cso(c,P,r,c.m('el'),True,k=10,name='keder')
def korvonal(w_top,w_bot,h,r_top,r_bot,n=14,step=.07):
    """trapéz lekerekített sarkokkal, z: 0..h"""
    pts=[]
    def arc(cx,cz,r,a0,a1):
        for i in range(n+1): a=a0+(a1-a0)*i/n; pts.append(Vector((cx+r*math.cos(a),cz+r*math.sin(a))))
    arc(w_bot-r_bot,r_bot,r_bot,-PI/2,0); arc(w_top-r_top,h-r_top,r_top,0,PI/2)
    arc(-w_top+r_top,h-r_top,r_top,PI/2,PI); arc(-w_bot+r_bot,r_bot,r_bot,PI,1.5*PI)
    return resample(pts+[pts[0]],step)[:-1]

def ut(P,n=20):  # yz-útvonal ívhossz szerint
    pts=resample(catmull([(0,y,z) for y,z in P],40),.01)
    L=(len(pts)-1)*.01
    def g(s):
        i=max(0,min(len(pts)-2,int(s/.01))); return pts[i].lerp(pts[i+1],s/.01-i)
    return g,L

# ---------- TERMÉKEK ----------
def zselic(c):
    """Keresztpántos nyeregtáska"""
    O=korvonal(1.18,1.22,1.75,.30,.62); D=lambda p:.36-.05*(p.y/1.75); bu=.10
    test(c,O,D,bu); szegely(c,O,D)
    g,L=ut([(.44,.75),(.45,1.2),(.42,1.60),(.30,1.795),(0,1.85),(-.30,1.80),(-.44,1.62),(-.505,1.2),(-.515,.8),(-.49,.42),(-.45,.2)])
    def f(x,s):
        p=g(s); k=max(0,1-abs(x/1.3)**2.6); 
        return Vector((x,p.y-(-1 if p.y>0 else 1)*(k-1)*.075*min(1,abs(p.y)/.4),p.z))
    ff=lambda x,s:f(-x,s)
    panel(c,rrect(1.17,1.19,.35,L-.02,.12,.86,16),ff,.035,name='fedel')
    # rézzár
    p=ff(0,L-.42); doboz(c,p+Vector((0,-.055,0)),(.30,.045,.36),rez(),.02); doboz(c,p+Vector((0,-.09,.0)),(.10,.05,.20),rez(),.022)
    test_nyomat(c,ff(0,L-1.02)+Vector((0,-.042,0)),.085,(0,-1,.03),(1,0,0))
    # oldalfülek, gyűrűk, pánt
    for sx in (-1,1):
        P=[Vector((sx*x,0,z)) for x,z in ((1.205,1.05),(1.215,1.4),(1.225,1.72),(1.26,1.80),(1.30,1.72),(1.27,1.4),(1.262,1.15))]
        szij(c,catmull(P,10),.26,.035,(0,1,0),name='ful'); szegecs(c,(sx*1.285,0,1.3),(sx,0,0),.05)
        gyuru(c,(sx*1.262,0,1.90),.19,.14,.026,(0,1,0),(0,0,1),sq=2.6)
    A=[(-1.262,0,1.99),(-1.25,.03,2.6),(-1.0,.16,3.35),(-.45,.22,3.85),(.15,.2,3.93),(.75,.12,3.62),(1.14,.04,2.9),(1.262,0,1.99)]
    szij(c,catmull(A,22),.19,.035,(0,1,0),name='pant')
    for sx in(-1,1): szegecs(c,(sx*1.285,.0,2.22),(sx,0,0),.04)
def tihany(c):
    """Shopper"""
    h=2.75;O=korvonal(1.78,1.45,h,.06,.22); D=lambda p:.30+.32*(1-max(0,p.y)/h)**.8
    test(c,O,D,.05); szegely(c,O,D,.026)
    # felső perem (gallér) és belső
    dt=.30
    def col(sgn):
        def f(x,s): return Vector((x*sgn*-1,sgn*(dt+.052-(abs(x)/1.8)**4*.05+(h-s)*.045),s))
        return f
    for sg in(-1,1): panel(c,rrect(1.70,1.765,h-.42,h+.10,0.0,0.0),(lambda ff:lambda x,s:ff(-x if sg<0 else -x,s))(col(sg)) if False else col(sg),.03,name='galler')
    doboz(c,(0,0,h+.0),(3.42,.52,.06),mat_sima('belso_'+c.szin,(.05,.03,.025),.95),.02,name='belso')
    # fogók
    for sg in(-1,1):
        y=sg*(dt+.10); P=[(-.72,y+sg*.05,h-.78),(-.71,y+sg*.02,h-.3),(-.70,y,h+.15),(-.62,y-sg*.04,h+.85),(-.34,y-sg*.08,h+1.32),(0,y-sg*.10,h+1.44),(.34,y-sg*.08,h+1.32),(.62,y-sg*.04,h+.85),(.70,y,h+.15),(.71,y+sg*.02,h-.3),(.72,y+sg*.05,h-.78)]
        szij(c,catmull(P,16),.19,.05,(lambda t,T:Vector((T.z,0,-T.x)) if True else 0),name='fogo')
        for sx in(-1,1): szegecs(c,(sx*.72,y+sg*.075,h-.68),(0,sg,0),.045); szegecs(c,(sx*.712,y+sg*.05,h-.22),(0,sg,0),.045)
    test_nyomat(c,(0,-.478,1.62),.13,(0,-1,.1),(1,0,0))
    # lógó címke
    P=[(1.0,-.42,h-.05),(1.0,-.475,h-.35),(1.0,-.505,h-.62)]; cso(c,catmull(P,8),.014,c.m('el'))
    panel(c,rrect(.17,.17,0,.62,.08,.08),lambda x,s:Vector((1.0+x,-.545-.045*s,h-.60-s)),.03,inset=.045,name='cimke')
def duna(c):
    """Aktatáska / laptoptáska"""
    O=korvonal(1.95,1.95,2.7,.16,.22); D=lambda p:.42; test(c,O,D,.035); szegely(c,O,D,.03)
    g,L=ut([(.47,1.5),(.475,2.1),(.46,2.55),(.36,2.76),(0,2.80),(-.36,2.77),(-.49,2.58),(-.52,2.1),(-.525,1.6),(-.52,1.05)])
    ff=lambda x,s:Vector((-x*-1,g(s).y,g(s).z))
    f2=lambda x,s:Vector((x*1,g(s).y,g(s).z))
    panel(c,rrect(1.93,1.95,.3,L-.02,.1,.42,14),f2,.038,name='fedel')
    # elülső zseb
    panel(c,rrect(1.72,1.72,.22,1.32,.16,.05),lambda x,s:Vector((x,-.47,s)),.035,name='zseb')
    for sx in(-1,1):
        x0=sx*1.12
        g3,L3=ut([(-.30,2.835),(-.42,2.82),(-.53,2.62),(-.567,2.1),(-.575,1.5),(-.565,1.0),(-.55,.62)])
        P=[Vector((x0,g3(i*L3/80).y,g3(i*L3/80).z)) for i in range(81)]
        szij(c,P,.27,.035,(1,0,0),name='csatszij')
        gyuru(c,(x0,-.625,1.02),.20,.155,.026,(1,0,0),(0,0,1),sq=5); cso(c,[Vector((x0,-.64,1.17)),Vector((x0,-.65,.86))],.018,rez())
        szij(c,[Vector((x0-.17,-.60,.80)),Vector((x0+.17,-.60,.80))],.09,.03,(0,0,1),oltes=False,name='bujtato')
        szegecs(c,(x0,-.585,1.32),(0,-1,0),.035)
    # fogó
    P=[(-.55,0,2.86),(-.53,0,3.02),(-.36,0,3.2),(0,0,3.25),(.36,0,3.2),(.53,0,3.02),(.55,0,2.86)]
    cso(c,catmull(P,14),lambda t:.062+.03*math.sin(PI*t),c.m(),k=16,name='fogo')
    for sx in(-1,1):
        doboz(c,(sx*.55,0,2.855),(.26,.30,.045),rez(),.02); gyuru(c,(sx*.55,0,2.93),.09,.09,.024,(0,1,0),(0,0,1))
        gyuru(c,(sx*2.03,0,2.42),.15,.12,.024,(0,1,0),(0,0,1),sq=2.6)
        szij(c,catmull([(sx*1.965,0,1.85),(sx*1.985,0,2.2),(sx*2.0,0,2.40),(sx*2.03,0,2.44),(sx*2.05,0,2.36),(sx*2.02,0,2.1),(sx*2.0,0,1.9)],8),.2,.03,(0,1,0),name='ful')
    test_nyomat(c,(0,-.507,.86),.11,(0,-1,0),(1,0,0))
def tokaj(c):
    """Vödörtáska"""
    n=72;V=[];F=[];uv=[]
    H=2.2; Z=[i/40*H for i in range(41)]
    def rad(z,a):
        t=z/H; r=.92+.05*math.sin(PI*t)-.10*t; fold=max(0,(t-.62)/.38)**1.4*.085*(math.sin(7*a)+.45*math.sin(11*a+1)); return r*(1-.22*max(0,(t-.72)/.28)**1.6)+fold
    prof=[(.0,.02),(.4,.0),(.75,.0),(.88,.02)]
    rows=[]
    for r,z in prof: rows.append([Vector((r*math.cos(2*PI*k/n)*1.0,r*math.sin(2*PI*k/n)*.86,z)) for k in range(n)])
    for z in Z[1:]: rows.append([Vector((rad(z,2*PI*k/n)*math.cos(2*PI*k/n),rad(z,2*PI*k/n)*.86*math.sin(2*PI*k/n),z)) for k in range(n)])
    for z in (H+.01,H-.05,H-.5,H-.9):
        rows.append([Vector(((rad(min(z,H),2*PI*k/n)-(.035 if z<H else .017))*math.cos(2*PI*k/n),(rad(min(z,H),2*PI*k/n)-(.035 if z<H else .017))*.86*math.sin(2*PI*k/n),z)) for k in range(n)])
    rows.append([Vector((0,0,H-.95))]*n)
    for i,r in enumerate(rows):
        for k,p in enumerate(r): V.append(p); uv.append((k/n*5.6,p.z))
    for i in range(len(rows)-1):
        for k in range(n): F.append((i*n+k,i*n+(k+1)%n,(i+1)*n+(k+1)%n,(i+1)*n+k))
    add_mesh(c,'vodor',V,F,[c.m()],uv=uv)
    P=lambda z,o:[Vector(((rad(z,2*PI*k/n)+o)*math.cos(2*PI*k/n),(rad(z,2*PI*k/n)+o)*.86*math.sin(2*PI*k/n),z)) for k in range(n)]
    szij(c,P(.24,.012),.42,.03,(0,0,1),True,name='talp')
    zz=H*.86; k0=8
    for k in range(k0):
        a=2*PI*(k+.5)/k0; q=Vector(((rad(zz,a)+.004)*math.cos(a),(rad(zz,a)+.004)*.86*math.sin(a),zz)); N=Vector((math.cos(a),math.sin(a),0)); gyuru(c,q+N*.008,.062,.062,.018,(-math.sin(a),math.cos(a),0),(0,0,1))
    cso(c,P(zz,.028),.024,c.m('el'),True,k=10,name='zsinor')
    for sx in(-1,1):
        cso(c,catmull([(sx*.03,-(rad(zz,-PI/2)*.86+.05),zz),(sx*.12,-.98,zz-.28),(sx*.15,-.965,zz-.72)],12),.024,c.m('el'),k=10); doboz(c,(sx*.15,-.965,zz-.80),(.075,.075,.2),rez(),.03)
    doboz(c,(0,-(rad(zz,-PI/2)*.86+.05),zz),(.2,.1,.13),c.m(),.03)
    for sx in(-1,1):
        x=rad(H*.8,0 if sx>0 else PI); szij(c,catmull([(sx*(x+.015),0,1.35),(sx*(x+.0),0,1.75),(sx*(x-.02),0,2.1),(sx*(x+.02),0,2.32),(sx*(x+.06),0,2.2),(sx*(x+.045),0,1.8),(sx*(x+.05),0,1.5)],8),.24,.03,(0,1,0),name='ful'); gyuru(c,(sx*(x+.02),0,2.40),.16,.13,.024,(0,1,0),(0,0,1),sq=2.6); szegecs(c,(sx*(x+.068),0,1.62),(sx,0,0),.045)
    x=rad(H*.8,0)+.02
    szij(c,catmull([(-x,0,2.5),(-x+.03,.02,3.0),(-.52,.08,3.62),(0,.1,3.85),(.52,.08,3.62),(x-.03,.02,3.0),(x,0,2.5)],22),.24,.04,(0,1,0),name='pant')
    test_nyomat(c,(0,-.835,.24),.1,(0,-1,0),(1,0,0))
def bakony(c):
    """Kétrét pénztárca – félig nyitva, állítva"""
    c.st=.6; w,h=1.1,.92; op=math.radians(33)
    X=Matrix.Rotation(0,3,'Z')
    def lap(sg,off=0.):
        d=Vector((sg*math.cos(op/2+0) if False else sg*math.sin(op),-math.cos(op)*1,0))
        return d
    # gerinc hátul (y=+), két szárny előre nyílik
    def f(x,s):  # x: -w..w kiterítve, s: magasság
        R=.10; a=abs(x); sg=1 if x>=0 else -1; th=PI/2-op
        arc=R*th
        if a<arc: q=a/R; return Vector((sg*R*math.sin(q),R*math.cos(q)-R,s))
        return Vector((sg*(R*math.sin(th)+(a-arc)*math.cos(th)),R*math.cos(th)-R-(a-arc)*math.sin(th),s))
    outer=lambda x,s:f(x,s)
    panel(c,rrect(w,w,0,h,.09,.09),lambda x,s:f(-x,s),.03,nx=60,inset=.05,name='kulso')
    inn=lambda o,k:(lambda x,s:f(x,s)+(f(x+.004,s)-f(x-.004,s)).cross(Vector((0,0,1))).normalized()*o)
    for i in range(3):  # kártyazsebek mindkét oldalon
        for sg in(-1,1):
            top=.80-.17*i; rows=rrect(.44,.44,.03,top,.05,.03)
            panel(c,rows,(lambda sg,i:lambda x,s:f(sg*.60+x,s)+(f(sg*.60+x+.004,s)-f(sg*.60+x-.004,s)).cross(Vector((0,0,1))).normalized()*(.012+.028*i))(sg,i),.02,inset=.045,mats=[c.m(),c.m('el')],name='zseb')
    test_nyomat(c,f(.60,.22)+(f(.604,.2)-f(.596,.2)).cross(Vector((0,0,1))).normalized()*.093,.055,(f(.604,.2)-f(.596,.2)).cross(Vector((0,0,1))),f(.604,.2)-f(.596,.2))
def tisza(c):
    """Hosszú cipzáros pénztárca"""
    c.st=.62; O=korvonal(1.0,1.0,1.05,.16,.12,step=.04); D=lambda p:.12; test(c,O,D,.035); szegely(c,O,D,.014)
    # cipzár fogsor a peremen
    P=[p for p in O if p.y>.18]; k=next(i for i in range(len(P)) if P[i].x>0 and P[i-1].x<0) if any(P[i].x>0 and P[i-1].x<0 for i in range(len(P))) else 0; P=P[k:]+P[:k]
    Q=resample([Vector((p.x*1.002,0,p.y)) for p in P],.036); V=[];F=[]
    for i,p in enumerate(Q[1:-1]):
        T=(Q[i+2]-Q[i]).normalized(); N=T.cross(Vector((0,1,0))); 
        for sg in(-1,1):
            q=p+T*(.009*sg)+Vector((0,sg*.014,0)); b=len(V)
            for a in(-1,1):
                for bb in(-1,1):
                    for cc in(-1,1): V.append(q+T*a*.0075+Vector((0,bb*.024,0))+N*cc*.016)
            F+=[(b+0,b+1,b+3,b+2),(b+4,b+6,b+7,b+5),(b+0,b+4,b+5,b+1),(b+2,b+3,b+7,b+6),(b+0,b+2,b+6,b+4),(b+1,b+5,b+7,b+3)]
    add_mesh(c,'cipzar',V,F,[rez()],smooth=False)
    doboz(c,(.74,-.0,1.075),(.15,.10,.05),rez(),.018)
    gyuru(c,(.74,-.07,1.03),.035,.05,.012,(1,0,0),(0,0,1)); 
    panel(c,rrect(.055,.075,0,.40,.04,.05),lambda x,s:Vector((.74+x,-.155-.03*s,.99-s)),.02,inset=.03,name='huzo')
    test_nyomat(c,(0,-.162,.52),.085,(0,-1,0),(1,0,0))
    for sg in(-1,):
        panel(c,rrect(.92,.92,.08,.36,.05,.0),lambda x,s:Vector((x,-.137-.012*max(0,1-(x/.92)**4),s)),.018,inset=.04,name='alsopant')
def matra(c):
    """Kártyatartó, kártyákkal"""
    c.st=.55; tilt=lambda x,s,o:Vector((x,-o,s))
    panel(c,rrect(.50,.50,0,.74,.07,.07),lambda x,s:Vector((x,.02,s)),.022,inset=.04)
    for i,(top,o) in enumerate(((.66,.014),(.53,.048),(.40,.074))):
        panel(c,rrect(.50,.50,0,top,.07,.02),(lambda o:lambda x,s:Vector((x,-o,s)))(o),.022,inset=.04,edges=None if False else 'all')
    for i,(z,o,col) in enumerate(((.17,.004,(.75,.72,.66)),(.06,.038,(.03,.03,.035)))):
        panel(Ctx2(c),rrect(.43,.43,.12+z,.64+z,.04,.04),(lambda o:lambda x,s:Vector((x+.0,-o,s)))(o),.008,mats=[mat_sima(f'kartya{i}',col,.3)]*2,inset=9,name='kartya')
    test_nyomat(c,(0,-.099,.18),.055,(0,-1,0),(1,0,0))
def Ctx2(c): return c
def hortobagy(c):
    """Feltekert öv"""
    c.st=.75; P=[];turn=3.35
    for i in range(300):
        t=i/299; a=t*turn*2*PI; r=.56+.075*a/(2*PI)*1.0; P.append(Vector((r*math.cos(a),r*math.sin(a),.19)))
    T=(P[-1]-P[-2]).normalized(); e=P[-1]
    for i in range(1,16): P.append(e+T*i*.028)
    szij(c,P,.35,.045,(0,0,1),name='ov')
    N=T.cross(Vector((0,0,1))); q=P[-1]+T*.17
    gyuru(c,q+N*.0,.21,.27,.032,T,(0,0,1),sq=5); cso(c,[q-T*.2+N*.03,q+T*.24+N*.045],.02,rez())
    szij(c,[p+N*.045 for p in P[-13:]],.35,.04,(0,0,1),name='visszahajt'); szegecs(c,P[-9]+N*.068+Vector((0,0,.09)),N,.04);szegecs(c,P[-9]+N*.068-Vector((0,0,.09)),N,.04)
    szij(c,[P[-5]+N*.085+Vector((0,0,-.215)),P[-5]+N*.085+Vector((0,0,.215))],.1,.03,T,oltes=False,name='bujtato')

MODELL=dict(zselic=zselic,tihany=tihany,duna=duna,tokaj=tokaj,bakony=bakony,tisza=tisza,matra=matra,hortobagy=hortobagy)
def epit(nev,szin,simple=False):
    c=Ctx(szin,simple); MODELL[nev](c); bpy.context.view_layer.update()
    e=bpy.data.objects.new(nev,None); bpy.context.collection.objects.link(e)
    for o in c.objs: o.parent=e
    return e,c.objs
