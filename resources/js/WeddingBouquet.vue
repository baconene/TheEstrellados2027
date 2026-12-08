<script setup>
import {ref,onMounted,onBeforeUnmount} from 'vue';
const ornament=ref(null);
const mobile=window.matchMedia('(pointer: coarse)').matches || window.innerWidth<=680;
const blooms=[
 {x:0,y:-39,z:17,r:25,tilt:-12},{x:-24,y:-21,z:5,r:22,tilt:-28},{x:26,y:-21,z:3,r:22,tilt:27},
 {x:-9,y:-9,z:25,r:23,tilt:13},{x:16,y:-45,z:-9,r:19,tilt:24},{x:-22,y:-47,z:-12,r:18,tilt:-23},
 {x:28,y:1,z:10,r:16,tilt:20},{x:-30,y:1,z:-8,r:17,tilt:-21}
];
const leaves=[[-31,-2,-15,-36], [30,-3,-18,38],[-23,-30,-22,-70],[25,-35,-20,69],[-12,-53,-22,-25],[13,-56,-24,25]];
const petalLayers=[{n:7,spread:.32,depth:2,size:.57,tilt:31},{n:6,spread:.22,depth:8,size:.43,tilt:46},{n:5,spread:.12,depth:13,size:.29,tilt:62}];
let frame=0,last=0,target=0,angle=0,motion;
function draw(){ornament.value?.style.setProperty('--bouquet-turn',angle.toFixed(3)+'deg');}
function tick(now){frame=0;if(mobile&&last&&now-last<30){frame=requestAnimationFrame(tick);return;}const dt=last?Math.min(50,now-last):16.7;last=now;const diff=target-angle;angle=Math.abs(diff)<.06?target:angle+diff*(1-Math.exp(-dt/150));draw();if(angle!==target)frame=requestAnimationFrame(tick);}
function scroll(){if(document.hidden)return;target=motion?.matches?0:Math.sin(window.scrollY/Math.max(1,window.innerHeight)*1.15)*31;if(motion?.matches){if(frame)cancelAnimationFrame(frame);frame=0;angle=0;draw();return;}if(!frame){last=0;frame=requestAnimationFrame(tick);}}
onMounted(()=>{motion=window.matchMedia('(prefers-reduced-motion: reduce)');window.addEventListener('scroll',scroll,{passive:true});window.addEventListener('resize',scroll,{passive:true});motion.addEventListener?.('change',scroll);scroll();});
onBeforeUnmount(()=>{if(frame)cancelAnimationFrame(frame);window.removeEventListener('scroll',scroll);window.removeEventListener('resize',scroll);motion?.removeEventListener?.('change',scroll);});
</script>
<template>
  <div ref="ornament" class="bouquet-ornament" aria-hidden="true">
    <div v-if="mobile" class="bouquet-mobile"><img :src="'/wedding-samples/white-floral-spray.svg'" alt="" decoding="async"></div>
    <div v-else class="bouquet-stage">
      <div class="bouquet-model">
        <div v-for="(b,i) in blooms" :key="'stem'+i" class="bouquet-stem" :style="{'--x':b.x+'px','--y':b.y+'px','--z':b.z+'px','--lean':(-b.x*.8)+'deg'}"></div>
        <div v-for="(l,i) in leaves" :key="'leaf'+i" class="leaf" :style="{transform:'translate3d('+l[0]+'px,'+l[1]+'px,'+l[2]+'px) rotateZ('+l[3]+'deg) rotateY(28deg)'}"></div>
        <div v-for="(b,i) in blooms" :key="i" class="bloom" :style="{'--r':b.r+'px',transform:'translate3d('+b.x+'px,'+b.y+'px,'+b.z+'px) rotateX('+b.tilt+'deg) rotateY('+(-b.tilt)+'deg)'}">
          <template v-for="(layer,j) in petalLayers" :key="j">
            <span v-for="n in layer.n" :key="n" class="rose-petal" :style="{width:b.r*layer.size+'px',height:b.r*(layer.size+.1)+'px',transform:'rotateZ('+((n-1)*360/layer.n+j*19)+'deg) translate3d(0,'+(-b.r*layer.spread)+'px,'+layer.depth+'px) rotateX('+layer.tilt+'deg)'}"></span>
          </template>
          <span class="rose-heart"></span>
        </div>
        <div class="ribbon"></div><div class="ribbon-tail first"></div><div class="ribbon-tail second"></div>
      </div>
    </div>
  </div>
</template>
<style scoped>
.bouquet-ornament{position:fixed;left:0;bottom:calc(12px + env(safe-area-inset-bottom,0px));width:clamp(80px,10vw,145px);aspect-ratio:1/1.2;z-index:7;pointer-events:none;--bouquet-turn:0deg;animation:bouquet-in 1.2s cubic-bezier(.16,1,.3,1) both}
.bouquet-stage{width:100%;height:100%;display:grid;place-items:center;perspective:400px}
.bouquet-model{position:relative;width:100px;height:120px;transform-style:preserve-3d;transform:scale(1) rotateZ(-16deg) rotateY(var(--bouquet-turn));}
@media(min-width:1200px){.bouquet-model{scale:1.15}}
.bloom,.leaf,.bouquet-stem,.ribbon,.ribbon-tail{position:absolute;left:50%;top:50%;transform-style:preserve-3d}
.bloom{width:0;height:0}.rose-petal{position:absolute;left:0;top:0;translate:-50% -68%;transform-origin:50% 87%;border-radius:54% 46% 40% 48% / 64% 62% 35% 35%;background:radial-gradient(ellipse at 38% 16%,#fff 8%,#fbfaf4 39%,#e8e1ce 76%,#c9bda3 100%);box-shadow:0 1px 2px #695b3530,inset 0 1px 1px #fff;backface-visibility:visible}
.rose-heart{position:absolute;width:calc(var(--r)*.23);height:calc(var(--r)*.24);left:0;top:0;translate:-50% -50%;transform:translateZ(16px);border-radius:50%;background:radial-gradient(circle at 30% 25%,#fffbea,#e7ddc0 65%,#b9aa82)}
.bouquet-stem{width:2px;height:65px;transform-origin:top center;transform:translate3d(var(--x),var(--y),var(--z)) rotateZ(var(--lean));background:linear-gradient(90deg,#536344,#a4ac80,#58694a);border-radius:2px}
.leaf{width:13px;height:31px;translate:-50% -50%;border-radius:75% 0 75% 0;background:linear-gradient(75deg,#60714d,#a7b399 49%,#667751 50%,#8b9976);box-shadow:0 2px 3px #49553b35}
.ribbon{width:23px;height:8px;translate:-50% 26px;transform:translateZ(20px) rotateZ(-2deg);border-radius:2px;background:linear-gradient(#fff8e6,#c9b795,#f4ead4)}
.ribbon-tail{width:7px;height:22px;translate:-50% 30px;transform-origin:top;background:linear-gradient(100deg,#fff8e6,#c9b795,#f7edd7);clip-path:polygon(0 0,100% 0,100% 100%,50% 86%,0 100%)}
.ribbon-tail.first{transform:translateZ(17px) rotateZ(21deg)}.ribbon-tail.second{transform:translateZ(18px) rotateZ(-25deg)}
@keyframes bouquet-in{from{opacity:0;translate:-8px 9px}to{opacity:1;translate:0 0}}
@media(max-width:680px){.bouquet-ornament{width:66px;left:0;bottom:calc(5px + env(safe-area-inset-bottom,0px));z-index:4}.bouquet-model{scale:.66}}
@media(prefers-reduced-motion:reduce){.bouquet-ornament{animation:none}}
.bouquet-mobile{width:100%;height:100%;perspective:250px;display:grid;place-items:center}.bouquet-mobile img{width:100%;height:100%;object-fit:contain;transform:rotateZ(-18deg) rotateY(var(--bouquet-turn));transform-origin:center;}
</style>
