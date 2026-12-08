<script setup>
import {ref,onMounted,onBeforeUnmount} from 'vue';
const canvas=ref(null), failed=ref(false);
const mobile=window.matchMedia('(pointer: coarse)').matches;
let gl,program,buffer,frame=0,resizeObserver,motion,angle=.55,target=.55,last=0,locations,count=0,disposed=false;
const vertex=`
attribute vec3 aPosition;
attribute vec3 aNormal;
uniform float uAngle;
uniform float uAspect;
varying vec3 vNormal;
varying vec3 vPosition;
void main(){
  float c=cos(uAngle),s=sin(uAngle);
  mat3 spin=mat3(c,0.,-s,0.,1.,0.,s,0.,c);
  float t=.42;mat3 tilt=mat3(1.,0.,0.,0.,cos(t),sin(t),0.,-sin(t),cos(t));
  vec3 p=tilt*spin*aPosition;
  vNormal=tilt*spin*aNormal;vPosition=p;
  float depth=4.4-p.z;
  gl_Position=vec4(p.x*2.75/uAspect,p.y*2.75,depth*.8-2.,depth);
}`;
const fragment=`
precision mediump float;
varying vec3 vNormal;
varying vec3 vPosition;
void main(){
  vec3 n=normalize(vNormal),view=normalize(vec3(0.,0.,4.4)-vPosition);
  vec3 r=reflect(-view,n);
  float band=smoothstep(.0,.12,abs(r.y-.35));
  float light=.22+.72*max(dot(n,normalize(vec3(-.6,.8,1.))),0.);
  float shine=pow(max(dot(reflect(normalize(vec3(.6,-.8,-1.)),n),view),0.),44.);
  float stripe=pow(max(0.,cos(r.x*8.+r.y*3.)),11.);
  vec3 gold=mix(vec3(.29,.17,.065),vec3(.97,.80,.48),light);
  gold=mix(vec3(.98,.92,.76),gold,band);
  gold+=vec3(1.,.96,.83)*(shine*.85+stripe*.23);
  float rim=pow(1.-max(dot(n,view),0.),3.);
  gold+=rim*vec3(.14,.10,.055);
  gl_FragColor=vec4(clamp(gold,0.,1.),1.);
}`;
function mesh(){
  const data=[],M=mobile?36:64,N=mobile?12:20;
  function point(i,j){
    const u=i/M*Math.PI*2,v=j/N*Math.PI*2;
    const cu=Math.cos(u),su=Math.sin(u),cv=Math.cos(v),sv=Math.sin(v);
    const radius=.92+.145*cv;
    const z=.28*sv;
    const radialNormal=cv/.145, axialNormal=sv/.28;
    const length=Math.hypot(radialNormal,axialNormal);
    return [radius*cu,radius*su,z,radialNormal*cu/length,radialNormal*su/length,axialNormal/length];
  }
  for(let i=0;i<M;i++)for(let j=0;j<N;j++){
    const a=point(i,j),b=point(i+1,j),c=point(i+1,j+1),d=point(i,j+1);
    data.push(...a,...b,...c,...a,...c,...d);
  }
  return new Float32Array(data);
}
function shader(type,source){
  const s=gl.createShader(type);gl.shaderSource(s,source);gl.compileShader(s);
  if(!gl.getShaderParameter(s,gl.COMPILE_STATUS)){gl.deleteShader(s);throw Error('Ring shader failed');}
  return s;
}
function setup(){
  gl=canvas.value.getContext('webgl',{alpha:true,antialias:true,premultipliedAlpha:false,powerPreference:'low-power'});
  if(!gl)throw Error('WebGL unavailable');
  const vs=shader(gl.VERTEX_SHADER,vertex),fs=shader(gl.FRAGMENT_SHADER,fragment);
  program=gl.createProgram();gl.attachShader(program,vs);gl.attachShader(program,fs);gl.linkProgram(program);gl.deleteShader(vs);gl.deleteShader(fs);
  if(!gl.getProgramParameter(program,gl.LINK_STATUS))throw Error('Ring link failed');
  const data=mesh();count=data.length/6;buffer=gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER,buffer);gl.bufferData(gl.ARRAY_BUFFER,data,gl.STATIC_DRAW);
  gl.useProgram(program);
  locations={position:gl.getAttribLocation(program,'aPosition'),normal:gl.getAttribLocation(program,'aNormal'),angle:gl.getUniformLocation(program,'uAngle'),aspect:gl.getUniformLocation(program,'uAspect')};
  gl.enableVertexAttribArray(locations.position);gl.vertexAttribPointer(locations.position,3,gl.FLOAT,false,24,0);
  gl.enableVertexAttribArray(locations.normal);gl.vertexAttribPointer(locations.normal,3,gl.FLOAT,false,24,12);
  gl.enable(gl.DEPTH_TEST);gl.clearColor(0,0,0,0);
}
function draw(){
  if(disposed||failed.value||!gl||gl.isContextLost())return;
  const el=canvas.value;
  if(!el)return;
  gl.viewport(0,0,el.width,el.height);
  gl.clear(gl.COLOR_BUFFER_BIT|gl.DEPTH_BUFFER_BIT);
  gl.uniform1f(locations.angle,angle%(2*Math.PI));
  gl.uniform1f(locations.aspect,el.width/Math.max(el.height,1));
  gl.drawArrays(gl.TRIANGLES,0,count);
}
function size(){
  if(!canvas.value||failed.value)return;
  const el=canvas.value,ratio=Math.min(window.devicePixelRatio||1,mobile?1:1.6);
  const w=Math.max(1,Math.round(el.clientWidth*ratio)),h=Math.max(1,Math.round(el.clientHeight*ratio));
  if(el.width!==w||el.height!==h){el.width=w;el.height=h;}
  draw();
}
function tick(now){
  frame=0;if(disposed||failed.value)return;
  if(mobile&&last&&now-last<30){frame=requestAnimationFrame(tick);return;}
  const dt=last?Math.min(66,now-last):16.7;last=now;
  const diff=target-angle;
  angle=Math.abs(diff)<.002?target:angle+diff*(1-Math.exp(-dt/155));
  draw();
  if(angle!==target)frame=requestAnimationFrame(tick);
}
function scroll(){
  if(disposed||failed.value||document.hidden)return;
  target=motion?.matches? .55 : .55+window.scrollY/Math.max(window.innerHeight,1)*Math.PI*1.15;
  if(motion?.matches){angle=target;if(frame)cancelAnimationFrame(frame);frame=0;draw();return;}
  if(!frame){last=0;frame=requestAnimationFrame(tick);}
}
function lost(e){e.preventDefault();failed.value=true;if(frame)cancelAnimationFrame(frame);frame=0;}
onMounted(()=>{
  motion=window.matchMedia('(prefers-reduced-motion: reduce)');
  try{
    setup();size();scroll();
    canvas.value.addEventListener('webglcontextlost',lost);
    if('ResizeObserver' in window){resizeObserver=new ResizeObserver(size);resizeObserver.observe(canvas.value);}
    window.addEventListener('scroll',scroll,{passive:true});window.addEventListener('resize',size,{passive:true});
    motion.addEventListener?.('change',scroll);
  }catch{failed.value=true;}
});
onBeforeUnmount(()=>{
  disposed=true;if(frame)cancelAnimationFrame(frame);
  resizeObserver?.disconnect();window.removeEventListener('scroll',scroll);window.removeEventListener('resize',size);motion?.removeEventListener?.('change',scroll);
  canvas.value?.removeEventListener('webglcontextlost',lost);
  if(gl){if(buffer)gl.deleteBuffer(buffer);if(program)gl.deleteProgram(program);}
});
</script>
<template>
  <div class="ring-ornament" aria-hidden="true">
    <canvas v-show="!failed" ref="canvas"></canvas>
    <div v-if="failed" class="ring-fallback"></div>
  </div>
</template>
<style scoped>
.ring-ornament{position:fixed;left:clamp(0px,.65vw,8px);top:calc(72px + env(safe-area-inset-top,0px));width:clamp(72px,10vw,138px);aspect-ratio:1;z-index:8;pointer-events:none;filter:drop-shadow(0 9px 7px #6b4a2325);animation:ring-in 1s cubic-bezier(.16,1,.3,1) both}
canvas{width:100%;height:100%;display:block}.ring-fallback{position:absolute;inset:20%;border:clamp(6px,1vw,12px) solid #b88d45;border-radius:50%;transform:rotate(-27deg) scaleX(.8);box-shadow:inset 2px 2px 4px #68471c,0 0 0 2px #f6dc93,3px 4px 2px #795d2d;background:transparent}
@keyframes ring-in{from{opacity:0;translate:-10px 8px}to{opacity:1;translate:0 0}}
@media(max-width:680px){.ring-ornament{width:62px;left:0;top:calc(67px + env(safe-area-inset-top,0px));z-index:4;opacity:.94;filter:none}}
@media(prefers-reduced-motion:reduce){.ring-ornament{animation:none}}
</style>
