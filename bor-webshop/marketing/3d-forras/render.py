"""Használat: python render.py <mód> ...   módok: termek | teszt"""
import bpy,sys,os,math
sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from modellek import *
def tiszta():
    bpy.ops.wm.read_factory_settings(use_empty=True)
    s=bpy.context.scene; s.render.engine='CYCLES'; s.cycles.device='CPU'; s.cycles.use_denoising=True; s.cycles.denoiser='OPENIMAGEDENOISE'
    s.cycles.max_bounces=6; s.cycles.adaptive_threshold=.02; s.view_settings.view_transform='AgX'; s.view_settings.look='AgX - Medium High Contrast'
    s.world=bpy.data.worlds.new('w'); s.world.use_nodes=True; s.world.node_tree.nodes['Background'].inputs[0].default_value=(1,.95,.9,1); s.world.node_tree.nodes['Background'].inputs[1].default_value=.18
    return s
def feny(loc,target,size,power,col=(1,1,1),sy=None):
    l=bpy.data.lights.new('l','AREA'); l.energy=power; l.size=size; l.color=col
    if sy: l.shape='RECTANGLE'; l.size_y=sy
    o=bpy.data.objects.new('l',l); bpy.context.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler(); return o
def kamera(loc,target,lens=70,shift=(0,0)):
    cd=bpy.data.cameras.new('c'); cd.lens=lens; o=bpy.data.objects.new('c',cd); bpy.context.collection.objects.link(o); o.location=loc
    o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler(); cd.shift_x,cd.shift_y=shift; bpy.context.scene.camera=o; return o
FAL={'konyak':(.50,.20,.085),'bordo':(.20,.022,.030),'fekete':(.21,.19,.18),'oliva':(.22,.215,.10),'homok':(.66,.48,.32)}
def terem(col,yb=3.2,R=1.2,w=40):
    V=[];F=[];P=[(-14,0)]+[(yb-R+R*math.sin(a*math.pi/40),R-R*math.cos(a*math.pi/40)) for a in range(21)]+[(yb,16)]
    for y,z in P: V+=[(-w/2,y,z),(w/2,y,z)]
    for i in range(len(P)-1): F.append((2*i,2*i+1,2*i+3,2*i+2))
    me=bpy.data.meshes.new('terem'); me.from_pydata(V,[],F); me.polygons.foreach_set('use_smooth',[True]*len(F)); o=bpy.data.objects.new('terem',me); bpy.context.collection.objects.link(o)
    me.materials.append(mat_sima('fal',col,.85)); return o
def hatar(objs):
    pts=[o.matrix_world@Vector(b) for o in objs for b in o.bound_box]
    return Vector([min(p[i] for p in pts) for i in range(3)]),Vector([max(p[i] for p in pts) for i in range(3)])
BEALL={ # forgatás z, kamera magasság-arány, kitöltés
 'zselic':(24,.16,.92),'tihany':(24,.12,.98),'duna':(24,.15,.98),'tokaj':(12,.17,.95),'bakony':(-14,.42,1.0),'tisza':(24,.2,1.0),'matra':(24,.2,.92),'hortobagy':(200,.75,.98)}
def termek(nev,szin,ki,px=1000,smp=96,rot=None,fal=None,ar=1.0):
    s=tiszta(); e,objs=epit(nev,szin); r,kh,fill=BEALL[nev]
    e.rotation_euler=(0,0,math.radians(-(r if rot is None else rot))); bpy.context.view_layer.update()
    a,b=hatar(objs); S=max(b.x-a.x,b.z-a.z,(b.y-a.y)*.9); C=(a+b)/2; e.location-=Vector((C.x,C.y,a.z)); H=b.z-a.z
    k=S/3.2  # fényméret-skála
    terem(fal or FAL[szin],yb=2.6*k+.6*(b.y-a.y),R=1.6*k)
    T=Vector((0,0,H*.5)); d=S*4.4/fill
    kamera((0,-d*math.cos(kh),T.z+d*math.sin(kh)),T,110)
    feny((-3.6*k,-2.6*k,4.6*k+H*.3),(0,0,H*.4),2.6*k,430*k*k,(1,.93,.85)); feny((4.5*k,-1.2*k,2.4*k),(0,0,H*.5),1.0*k,120*k*k,(1,.88,.76),3.4*k); feny((0,-7*k,3*k),(0,0,H*.5),5*k,95*k*k)
    s.render.resolution_x=int(px*ar); s.render.resolution_y=px; s.cycles.samples=smp; s.render.filepath=ki; s.render.image_settings.file_format='PNG'
    bpy.ops.render.render(write_still=True)
def rak(nev,szin,loc,rot=(0,0,0),k=1.0):
    e,o=epit(nev,szin); e.scale=(k,)*3; e.location=loc; e.rotation_euler=[math.radians(a) for a in rot]; bpy.context.view_layer.update(); return e
def tomb(loc,size,col,bev=.03):
    c=Ctx('konyak'); return doboz(c,(loc[0],loc[1],loc[2]+size[2]/2),size,mat_sima('fal_'+str(col),col,.85),bev,name='tomb')
def henger(loc,r,h,col):
    bpy.ops.mesh.primitive_cylinder_add(radius=r,depth=h,vertices=128,location=(loc[0],loc[1],loc[2]+h/2)); o=bpy.context.object
    m=o.modifiers.new('b','BEVEL'); m.width=.03; m.segments=4; m.limit_method='ANGLE'; o.data.polygons.foreach_set('use_smooth',[True]*len(o.data.polygons)); o.data.set_sharp_from_angle(angle=.6); o.data.materials.append(mat_sima('fal_'+str(col),col,.85)); return o
def boltiv(x,y,w,h,mely,col):
    """Falba vágott boltíves fülke"""
    n=40; P=[(-w/2,0)]+[(-w/2*math.cos(math.pi*i/n),h-w/2+w/2*math.sin(math.pi*i/n)) for i in range(n+1)]+[(w/2,0)]
    V=[(x+a,y+d,z) for d in(0,mely) for a,z in P]; N=len(P); F=[(i,i+1,N+i+1,N+i) for i in range(N-1)]+[tuple(range(N,2*N))]
    me=bpy.data.meshes.new('iv'); me.from_pydata(V,[],F); o=bpy.data.objects.new('iv',me); bpy.context.collection.objects.link(o); me.materials.append(mat_sima('fal_'+str(col),col,.85))
    # fal a fülke körül
    B=[(-w/2-20,0)]+[(-w/2-20,30)]+[(w/2+20,30)]+[(w/2+20,0)]
    V=[];F=[]
    for a,z in P: V+= [(x+a,y,z)]
    M=len(V); out=[(-w/2-20,0)]+[(-20-w/2+(w+40)*i/n,30) for i in range(n+1)]+[(w/2+20,0)]
    for a,z in out: V.append((x+a,y,z))
    F=[(i,M+i,M+i+1,i+1) for i in range(M-1)]
    me=bpy.data.meshes.new('falkeret'); me.from_pydata(V,[],F); o=bpy.data.objects.new('falkeret',me); bpy.context.collection.objects.link(o); me.materials.append(mat_sima('fal_'+str(col),col,.85))
def padlo(col):
    me=bpy.data.meshes.new('p'); me.from_pydata([(-30,-30,0),(30,-30,0),(30,12,0),(-30,12,0)],[],[(0,1,2,3)]); o=bpy.data.objects.new('p',me); bpy.context.collection.objects.link(o); me.materials.append(mat_sima('fal_'+str(col),col,.85))
BORDO=(.17,.017,.026); KONY=(.52,.21,.09); MELY=(.10,.010,.016)
def kesz(ki,w,h,smp):
    s=bpy.context.scene; s.render.resolution_x=w; s.render.resolution_y=h; s.cycles.samples=smp; s.render.filepath=ki; s.render.image_settings.file_format='PNG'; bpy.ops.render.render(write_still=True)
def jelenet_boltiv(ki,w,h,smp,cam):
    """Bordó tér boltíves fülkével, konyak táskákkal"""
    tiszta(); padlo(BORDO); boltiv(0,3.2,5.6,7.6,2.2,BORDO)
    tomb((-1.75,.6,0),(3.3,2.6,.75),BORDO); henger((2.05,.2,0),1.35,1.7,BORDO); tomb((.35,2.0,0),(3.2,1.6,2.35),BORDO)
    rak('duna','konyak',(-1.75,.6,.75),(0,0,-16)); rak('zselic','konyak',(2.05,.15,1.7),(0,0,-26)); rak('tokaj','homok',(.2,2.0,2.35),(0,0,10),.92)
    rak('bakony','bordo',(1.0,-1.75,0),(0,0,22)); rak('hortobagy','konyak',(-.75,-1.9,0),(0,0,150),.85)
    feny((-6.5,-4.5,8.5),(0,.5,1.5),2.2,1350,(1,.90,.79)); feny((7,-5,4),(1,0,2),3,300,(1,.8,.66)); feny((0,-12,5),(0,0,2),7,260)
    kamera(*cam[:2],lens=cam[2],shift=cam[3]); kesz(ki,w,h,smp)
def jelenet_lebeg(ki,w,h,smp,cam):
    """Lebegő táskák konyak térben"""
    tiszta(); terem(KONY,yb=5,R=3)
    rak('zselic','bordo',(.0,0,2.7),(10,-13,-28),1.1); rak('tihany','konyak',(-3.0,2.1,3.7),(-8,16,22),.8); rak('tokaj','bordo',(2.95,1.7,3.95),(12,-14,8),.85)
    rak('tisza','konyak',(2.0,-.9,1.35),(20,18,-24),.8); rak('bakony','konyak',(-1.95,-1.1,1.5),(16,-20,-20),.9); rak('matra','bordo',(-.35,-1.6,1.15),(18,22,-20),.85); rak('matra','konyak',(1.55,.9,6.35),(-10,-30,-20),.85); rak('hortobagy','bordo',(-1.1,.9,6.3),(-60,14,20),.8)
    feny((-5.5,-5,9),(0,0,3),2.6,1350,(1,.93,.85)); feny((7,-3,3),(0,0,3),3,380,(1,.85,.7)); feny((0,-12,4),(0,0,3),7,280)
    kamera(*cam[:2],lens=cam[2],shift=cam[3]); kesz(ki,w,h,smp)
def jelenet_apro(ki,w,h,smp,cam):
    """Pénztárcák, kártyatartó, öv"""
    tiszta(); O=(.20,.185,.075); terem(O,yb=3.4,R=1.6)
    tomb((-1.0,.55,0),(1.9,1.3,.5),O); tomb((.75,.9,0),(1.5,1.2,1.0),O); tomb((1.55,-.15,0),(1.0,1.0,.32),O)
    rak('tisza','konyak',(-1.0,.55,.5),(-6,0,-18),.95); rak('bakony','oliva',(.75,1.05,1.0),(0,0,18),.95); rak('matra','konyak',(1.55,-.1,.32),(-9,0,-22),.95); rak('hortobagy','konyak',(.05,-.85,0),(0,0,195),.72)
    feny((-3.6,-2.6,4.6),(0,.3,.6),1.4,560,(1,.92,.82)); feny((4,-2,2),(0,0,.6),1.4,120,(1,.86,.7)); feny((0,-7,3),(0,0,.6),4,95)
    kamera(*cam[:2],lens=cam[2],shift=cam[3]); kesz(ki,w,h,smp)
JEL={ # név: (függvény, szél., mag., kamera(hely, cél, objektív, eltolás))
 'hero-szeles':(jelenet_boltiv,2400,1200,((0,-17,4.0),(0,0,3.0),42,(-.17,-.02))),
 'boltiv-1x1':(jelenet_boltiv,1080,1080,((-1.2,-18,3.9),(0,0,2.9),72,(0,.07))),
 'boltiv-4x5':(jelenet_boltiv,1080,1350,((-1.2,-18,3.9),(0,0,2.9),64,(0,.09))),
 'boltiv-9x16':(jelenet_boltiv,1080,1920,((-1.2,-19,3.9),(0,0,2.9),47,(0,.05))),
 'lebeg-1x1':(jelenet_lebeg,1080,1080,((0,-17,3.6),(0,0,3.9),68,(0,.055))),
 'lebeg-4x5':(jelenet_lebeg,1080,1350,((0,-17,3.6),(0,0,3.9),60,(0,.07))),
 'lebeg-9x16':(jelenet_lebeg,1080,1920,((0,-17,3.6),(0,0,3.9),50,(0,.05))),
 'lebeg-szeles':(jelenet_lebeg,1200,628,((0,-17,3.6),(0,0,3.9),48,(-.19,.0))),
 'apro-1x1':(jelenet_apro,1080,1080,((0,-9,2.7),(.15,0,.95),82,(0,.08))),
 'apro-szeles':(jelenet_apro,1600,1000,((0,-9,2.7),(.15,0,.95),70,(0,-.01))),
}
def video(nev,szin,kikonyvtar,w,h,db,smp,lebeg=False):
    """Végtelenített 360 fokos forgás"""
    s=tiszta(); col=BORDO if szin=='konyak' else KONY; e,objs=epit(nev,szin); a,b=hatar(objs); C=(a+b)/2; H=b.z-a.z
    terem(col,yb=4.2,R=2.4); henger((0,0,0),1.75,.4,col)
    p=bpy.data.objects.new('forgo',None); bpy.context.collection.objects.link(p); e.parent=p; e.location=(-C.x,-C.y,.4-a.z)
    for f,r in((1,0),(db+1,2*math.pi)):
        p.rotation_euler=(0,0,r); p.keyframe_insert('rotation_euler',frame=f)
    act=p.animation_data.action
    for fc in act.layers[0].strips[0].channelbags[0].fcurves:
        for kp in fc.keyframe_points: kp.interpolation='LINEAR'
    feny((-4.2,-3.4,5.8),(0,0,1.8),2,780,(1,.92,.82)); feny((5,-1.5,2.6),(0,0,1.6),1.4,240,(1,.85,.72),3.6); feny((0,-8,3),(0,0,1.8),5,170)
    kamera((0,-16,3.6),(0,0,.4+H*.5),88 if h==w else 96,(0,0) if h==w else (0,.03))
    s.render.resolution_x=w; s.render.resolution_y=h; s.cycles.samples=smp; s.render.use_persistent_data=True; s.frame_start=1; s.frame_end=db; s.render.filepath=kikonyvtar+'/'; s.render.image_settings.file_format='PNG'; bpy.ops.render.render(animation=True)
def glb(nev,szin,ki):
    """Könnyített, webes 3D modell"""
    tiszta(); e,objs=epit(nev,szin,True)
    bpy.ops.object.select_all(action='DESELECT')
    for o in objs:
        o.select_set(True)
    bpy.context.view_layer.objects.active=[o for o in objs if o.type=='MESH'][0]; bpy.ops.object.convert(target='MESH'); 
    import numpy as np; fp=os.path.join(os.path.dirname(os.path.abspath(__file__)),'barka.png')
    if os.path.exists(fp):
        for m in bpy.data.materials:
            if not m.name.startswith('bor_'): continue
            nt=m.node_tree; b=nt.nodes['Principled BSDF']; tx=nt.nodes.new('ShaderNodeTexImage'); tx.image=bpy.data.images.load(fp,check_existing=True); tx.image.colorspace_settings.name='Non-Color'
            mp=nt.nodes.new('ShaderNodeMapping'); mp.inputs['Scale'].default_value=(1.6,1.6,1.6); uvn=nt.nodes.new('ShaderNodeUVMap'); uvn.uv_map='UV'; nm=nt.nodes.new('ShaderNodeNormalMap'); nm.inputs['Strength'].default_value=.6
            nt.links.new(uvn.outputs[0],mp.inputs[0]); nt.links.new(mp.outputs[0],tx.inputs[0]); nt.links.new(tx.outputs[0],nm.inputs['Color']); nt.links.new(nm.outputs[0],b.inputs['Normal'])
    M=[o for o in objs]; bpy.ops.object.select_all(action='DESELECT')
    for o in M: o.select_set(True)
    bpy.context.view_layer.objects.active=M[0]; bpy.ops.object.parent_clear(type='CLEAR_KEEP_TRANSFORM'); bpy.ops.object.join(); o=bpy.context.object; o.name=nev; o.scale=(.1,.1,.1); bpy.ops.object.transform_apply(scale=True)
    bpy.ops.export_scene.gltf(filepath=ki,use_selection=True,export_apply=True,export_image_format='JPEG',export_jpeg_quality=82)
if __name__=='__main__':
    m=sys.argv[1]
    if m=='jelenet':
        k=float(sys.argv[3]); smp=int(sys.argv[4])
        for n in sys.argv[5:]: f,w,h,cam=JEL[n]; f(os.path.join(sys.argv[2],n+'.png'),int(w*k),int(h*k),smp,cam)
    if m=='video': video(sys.argv[2],sys.argv[3],sys.argv[4],*map(int,sys.argv[5:9]))
    if m=='glb':
        for n in sys.argv[3:]: nn,sz=n.split(':'); glb(nn,sz,os.path.join(sys.argv[2],f'{nn}-{sz}.glb'))
    if m=='teszt':
        for n in sys.argv[3:]: nn,sz=n.split(':'); termek(nn,sz,os.path.join(sys.argv[2],f'{nn}-{sz}.png'),520,24)
    if m=='termek':
        for n in sys.argv[3:]:
            nn,sz=n.split(':')[:2]; v=n.split(':')[2] if n.count(':')>1 else ''
            termek(nn,sz,os.path.join(sys.argv[2],f'{nn}-{sz}{"-"+v if v else ""}.png'),1000,int(os.environ.get('MINTA',72)),{'':None,'2':-38 if nn!='hortobagy' else 120,'3':180}[v])
