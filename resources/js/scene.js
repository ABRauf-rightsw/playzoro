import * as T from 'three'
export function scene(root){
 const renderer=new T.WebGLRenderer({alpha:true,antialias:true,powerPreference:'low-power'})
 const scene=new T.Scene(),camera=new T.PerspectiveCamera(38,1.2,.1,80)
 camera.position.z=9;renderer.setSize(900,750,false);root.append(renderer.domElement)
 const coin=new T.Group();scene.add(coin);coin.position.y=.63;coin.rotation.y=-.6
 const tex=new T.TextureLoader().load('/coin.svg',()=>root.classList.add('loaded'));tex.colorSpace=T.SRGBColorSpace
 const edge=new T.MeshStandardMaterial({color:0xe08b13,metalness:.65,roughness:.36})
 const disk=new T.Mesh(new T.CylinderGeometry(1.63,1.63,.28,128),edge);disk.rotation.x=Math.PI/2;coin.add(disk)
 const front=new T.Mesh(new T.CircleGeometry(1.66,128),new T.MeshBasicMaterial({map:tex,transparent:true}));front.position.z=.16;coin.add(front)
 const ridges=new T.InstancedMesh(new T.BoxGeometry(.04,.048,.265),new T.MeshStandardMaterial({color:0xffcb48}),120)
 for(let i=0;i<120;i++){const a=i*Math.PI/60,m=new T.Matrix4().makeRotationZ(a);m.setPosition(1.632*Math.cos(a),1.632*Math.sin(a),0);ridges.setMatrixAt(i,m)}coin.add(ridges)
 const light=new T.DirectionalLight(0xffe4b9,4);light.position.set(-3,4,3);scene.add(light,new T.AmbientLight(0xffffff,1.1))
 const points=new T.BufferGeometry(),arr=[];for(let i=0;i<230;i++)arr.push(Math.random()*7-3.5,Math.random()*5-2.5,Math.random()*3-3)
 points.setAttribute('position',new T.Float32BufferAttribute(arr,3))
 const dust=new T.Points(points,new T.PointsMaterial({size:.018,color:0x6bffbd}));scene.add(dust)
 let x=0,y=0;root.onpointermove=e=>{const r=root.getBoundingClientRect();x=(e.clientX-r.left)/r.width-.5;y=(e.clientY-r.top)/r.height-.5};root.onpointerleave=()=>x=y=0
 let raf,previous=0
 function frame(ms){raf=requestAnimationFrame(frame);if(ms-previous<32)return;previous=ms;const t=ms/1000
 coin.rotation.y+=(-.6+Math.sin(t*.75)*.12+x*.58-coin.rotation.y)*.12;coin.rotation.x+=(.13+y*.6-coin.rotation.x)*.1;coin.rotation.z=.22;coin.position.y=.63+Math.sin(t*1.6)*.09;dust.rotation.z=t*.035;renderer.render(scene,camera)}
 new IntersectionObserver(([e])=>{cancelAnimationFrame(raf);if(e.isIntersecting)raf=requestAnimationFrame(frame)}).observe(root)
}