<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import WeddingRing from './WeddingRing.vue';
import WeddingBouquet from './WeddingBouquet.vue';
import { createWeddingScroll } from './weddingScroll.js';
const props = defineProps({ wedding: Object, guest: String, forceOpen: Boolean });
const storageKey = 'estrellados:opened:v3:' + window.location.pathname;
const readOpened = () => { try { return sessionStorage.getItem(storageKey); } catch { return null; } };
const remembered = readOpened();
const stage = ref(remembered === 'closed' ? 'sealed' : props.forceOpen || remembered === '1' ? 'letter' : 'sealed');
const step = ref(0);
const root = ref(null);
const envelope = ref(null);
const story = ref(null);
const letter = ref(null);
const closing = ref(false);
const opening = ref(false);
const activePhoto = ref(null);
const dialog = ref(null);
let timer, observer, scrollFrame, motionQuery, smoothScroll;
let visibleChapters = new Set();
let drift = new WeakMap();
let lastFrame = 0;
const artwork = computed(() => props.wedding.artwork || {});
const original = computed(() => props.wedding.photo_url ? {url:props.wedding.photo_url,caption:'Wedding artwork'} : null);
const couple = computed(() => artwork.value.collage && !artwork.value.collage.is_sample ? artwork.value.collage : original.value || artwork.value.collage);
const chapters = computed(() => [
  {k:'groom',label:'Chapter I · The groom',title:'Jericho',copy:props.wedding.story_groom || 'Every great story begins with a person, a life, and a world of possibilities.',photo:artwork.value.groom},
  {k:'bride',label:'Chapter II · The bride',title:'Camille',copy:props.wedding.story_bride || 'A different path, a different story, and a heart full of possibilities.',photo:artwork.value.bride},
  {k:'beginning',label:'Chapter III · Two paths',title:'The beginning',copy:props.wedding.story_beginning || 'Two stories, one beautiful beginning.',photo:artwork.value.memory_1 || couple.value,detail:artwork.value.gallery_1},
  {k:'journey',label:'Chapter IV · Together',title:'Our journey',copy:props.wedding.story_journey || 'Love is in the little things, and in all the moments we choose to share.',photo:artwork.value.memory_2 || couple.value,detail:artwork.value.gallery_2},
  {k:'forever',label:'Chapter V · A new chapter',title:'Here’s to forever',copy:props.wedding.story_forever || 'And now, a new chapter awaits. We would love for you to be part of it.',photo:artwork.value.memory_3 || couple.value,detail:artwork.value.closing},
]);

const gallery = computed(() => ['gallery_1','gallery_2','gallery_3','gallery_4'].map(k=>artwork.value[k]).filter(Boolean));
const date = computed(() => props.wedding.wedding_date ? new Intl.DateTimeFormat('en-US',{dateStyle:'full',timeZone:'Asia/Manila'}).format(new Date(props.wedding.wedding_date+'T12:00:00+08:00')) : 'Date to follow');
const ceremony = computed(() => {const t=props.wedding.ceremony_time;if(!t)return 'Time to follow';const [h,m]=t.split(':').map(Number);return (h%12||12)+':'+String(m).padStart(2,'0')+' '+(h>=12?'PM':'AM');});
const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const touchDevice = window.matchMedia('(pointer: coarse)');
const reduced = () => motionPreference.matches;
const lightweight = () => reduced() || touchDevice.matches;
function remember(value='1'){try{sessionStorage.setItem(storageKey,value)}catch{}}
function setupChapters(){
  observer?.disconnect();
  visibleChapters.clear();
  drift = new WeakMap();
  if (!story.value || !('IntersectionObserver' in window)) return;
  observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (entry.isIntersecting) {
        entry.target.classList.add('revealed');
        visibleChapters.add(entry.target);
      } else {
        visibleChapters.delete(entry.target);
      }
    }
    updateScroll();
  }, {rootMargin:'8% 0px 8% 0px',threshold:0});
  story.value.querySelectorAll('[data-chapter]').forEach(el=>observer.observe(el));
}
function openEnvelope(){
  if(opening.value || closing.value)return;
  opening.value=true;
  remember();
  timer=window.setTimeout(async()=>{
    stage.value='story';opening.value=false;await nextTick();
    window.scrollTo({top:0,behavior:'instant'});
    setupChapters();story.value?.focus({preventScroll:true});
  },reduced()?0:1450);
}
function closeEnvelope(){
  if(closing.value)return;
  closing.value=true;
  observer?.disconnect();
  remember('closed');
  timer=window.setTimeout(async()=>{
    stage.value='sealed';step.value=0;opening.value=false;closing.value=false;
    await nextTick();window.scrollTo({top:0,behavior:'instant'});
    envelope.value?.focus({preventScroll:true});
  },reduced()?0:2100);
}
function showPhoto(photo){activePhoto.value=photo;nextTick(()=>dialog.value?.showModal());}
function setScroll(){
  const locked=stage.value==='sealed'||closing.value;
  document.documentElement.classList.toggle('invitation-locked',locked);
  document.documentElement.classList.toggle('wedding-story-scroll',stage.value==='story'&&!closing.value);
  smoothScroll?.setEnabled(!locked);
}
function updateScroll(){
  if (!scrollFrame && stage.value==='story' && !closing.value) {
    lastFrame=0;
    scrollFrame=requestAnimationFrame(animateChapters);
  }
}
function animateChapters(now){
  scrollFrame=null;
  if(stage.value!=='story'||!story.value||closing.value)return;
  const h=window.innerHeight || 1;
  const dt=lastFrame?Math.min(50,now-lastFrame):16.7;
  lastFrame=now;
  const blend=1-Math.exp(-dt/120);
  const simple=lightweight();
  let unsettled=false, nearest=Infinity, selected=step.value;
  const updates=[];
  for(const node of visibleChapters){
    const box=node.getBoundingClientRect();
    const distance=Math.abs(box.top+box.height/2-h/2);
    if(distance<nearest){nearest=distance;selected=Number(node.dataset.chapter);}
    const offset=Math.max(-1,Math.min(1,(box.top+box.height/2-h/2)/h));
    const target=simple?0:offset*16;
    const previous=drift.get(node)??0;
    const value=Math.abs(target-previous)<.12?target:previous+(target-previous)*blend;
    drift.set(node,value);
    if(!simple || previous!==0)updates.push([node,value]);
    if(value!==target)unsettled=true;
  }
  for(const [node,value] of updates)node.style.setProperty('--drift',value.toFixed(2)+'px');
  if(selected!==step.value)step.value=selected;
  if(unsettled&&!simple)scrollFrame=requestAnimationFrame(animateChapters);
}
function onMotionChange(){
  if(lightweight()){
    for(const node of story.value?.querySelectorAll('[data-chapter]')||[])node.style.setProperty('--drift','0px');
    drift=new WeakMap();
  }
  updateScroll();
}
watch([stage,closing],setScroll);
onMounted(()=>{
  smoothScroll=createWeddingScroll();
  setScroll();if(props.forceOpen&&remembered!=='closed')remember();
  motionQuery=motionPreference;
  touchDevice.addEventListener?.('change',onMotionChange);
  motionQuery.addEventListener?.('change',onMotionChange);
  window.addEventListener('scroll',updateScroll,{passive:true});
  window.addEventListener('resize',updateScroll,{passive:true});
});
onBeforeUnmount(()=>{
  window.clearTimeout(timer);observer?.disconnect();visibleChapters.clear();
  smoothScroll?.destroy();document.documentElement.classList.remove('wedding-story-scroll');
  if(scrollFrame)cancelAnimationFrame(scrollFrame);
  motionQuery?.removeEventListener?.('change',onMotionChange);
  touchDevice.removeEventListener?.('change',onMotionChange);
  document.documentElement.classList.remove('invitation-locked');
  window.removeEventListener('scroll',updateScroll);window.removeEventListener('resize',updateScroll);
});
</script>
<template>
  <div ref="root" class="experience" :class="{ 'ring-visible':stage!=='sealed' && !closing }">
    <WeddingRing v-if="stage!=='sealed' && !closing" />
    <WeddingBouquet v-if="stage!=='sealed' && !closing" />
    <section v-if="stage==='sealed'" class="sealed-scene" :class="{'is-opening':opening}" aria-label="Sealed wedding invitation">
      <button ref="envelope" type="button" class="sealed-envelope" :class="{opening}" :disabled="opening" aria-label="Open wedding invitation" @click="openEnvelope">
        <span class="envelope-back"></span>
        <span class="envelope-insert"><small>A love letter from</small><span>Jericho <i>&amp;</i> Camille</span><small>{{ wedding.wedding_date ? date : 'With love' }}</small></span>
        <span class="envelope-front"></span>
        <span class="envelope-fold">
          <svg class="lace" viewBox="0 0 540 340" preserveAspectRatio="none" aria-hidden="true">
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#c8c1b2" stroke-width="15" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 13"/>
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#fffef9" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 13"/>
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#ded9ce" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 5"/>
            <path d="M5 4 L270 197 L535 4" fill="none" stroke="#fefbf5" stroke-width="4"/>
          </svg>
          <span class="envelope-title"><small>A love letter from</small><i>Jericho &amp; Camille</i></span>
        </span>
        <span class="envelope-seal"><span class="seal-flourish">❦</span><i>J &amp; C</i></span>
        <span class="envelope-recipient" v-if="guest">For {{ guest }}</span>
        <span class="tap-label">Open the invitation</span>
      </button>
    </section>
    <section v-if="stage==='story'" ref="story" tabindex="-1" class="scroll-story" aria-label="Our love story">
      <div class="story-top"><span>J &amp; C — {{ wedding.wedding_date?.slice(0,4) || '2027' }}</span><span class="chapter-counter">{{ step+1 }} / {{ chapters.length }}</span>
        <div class="story-progress" aria-label="Story progress"><span v-for="(chapter,i) in chapters" :key="chapter.k" :class="{done:i<=step}"></span></div>
      </div>
      <section v-for="(chapter,i) in chapters" :key="chapter.k" :data-chapter="i" class="story-chapter" :class="[chapter.k,{revealed:i===0}]">
        <div class="chapter-layout">
          <div class="chapter-art">
            <span class="paper-scrap one"></span><span class="paper-scrap two"></span><span class="chapter-number">0{{ i+1 }}</span>
            <div class="floral-backdrop" aria-hidden="true"><img class="flower-spray spray-top" :src="'/wedding-samples/white-floral-spray.svg'" alt=""><img class="flower-spray spray-bottom" :src="'/wedding-samples/white-floral-spray.svg'" alt=""><span v-for="n in 6" :key="n" class="scattered-petal" :class="'petal-'+n"></span></div>
            <figure v-if="chapter.photo" class="story-photo crumpled-photo"><img :src="chapter.photo.url" :alt="chapter.photo.is_sample?'Temporary stock wedding photograph':chapter.photo.caption||'Wedding photograph'" referrerpolicy="no-referrer" decoding="async" :loading="i===0?'eager':'lazy'"><figcaption v-if="chapter.photo.is_sample">Sample photography</figcaption></figure>
            <figure v-if="chapter.detail" class="detail-photo crumpled-photo"><img :src="chapter.detail.url" :alt="chapter.detail.is_sample?'Temporary stock wedding photograph':chapter.detail.caption||'Wedding detail'" referrerpolicy="no-referrer" decoding="async" loading="lazy"><figcaption v-if="chapter.detail.is_sample">Sample</figcaption></figure>
            <div v-if="!chapter.photo" class="art-monogram">J &amp; C</div>
            <span class="paper-tape"></span>
          </div>
          <div class="chapter-copy"><p class="eyebrow">{{ chapter.label }}</p><h1>{{ chapter.title }}</h1><div class="chapter-rule">✧</div><p>{{ chapter.copy }}</p></div>
        </div>
        <p class="scroll-cue" aria-hidden="true">{{ i===chapters.length-1?'Your invitation awaits':'Scroll to continue' }} <span>↓</span></p>
      </section>
    </section>
    <main v-if="stage!=='sealed'" ref="letter" tabindex="-1" class="opened-experience">
      <div class="opened-envelope" aria-hidden="true"><div class="open-flap"></div><div class="open-pocket"></div><span>JC</span></div>
      <div class="letter-sheet">
        <div class="letter-heading"><p class="eyebrow">The Estrellados · Wedding invitation</p><p class="letter-monogram">J <i>&amp;</i> C</p><p v-if="guest" class="guest-salutation">Dear {{ guest }},</p><p class="eyebrow">Together with their families</p><h1>Jericho <i>&amp; Camille</i></h1><p class="letter-message">{{ wedding.invitation_message || 'Joyfully invite you to celebrate their wedding and share in the beginning of their next chapter.' }}</p><div class="letter-date">{{ date }}<small>{{ ceremony }}</small></div><p v-if="wedding.ceremony_venue">{{ wedding.ceremony_venue }}</p><p v-if="wedding.ceremony_address" class="address">{{ wedding.ceremony_address }}</p><p class="scroll-letter" aria-hidden="true">Unfold the details ↓</p></div>
        <div v-if="couple" class="letter-photo-garden"><img class="letter-floral left" :src="'/wedding-samples/white-floral-spray.svg'" alt="" aria-hidden="true"><img class="letter-floral right" :src="'/wedding-samples/white-floral-spray.svg'" alt="" aria-hidden="true"><figure class="letter-image crumpled-photo"><img :src="couple.url" :alt="couple.is_sample?'Temporary stock wedding photograph':couple.caption||'Wedding artwork'" referrerpolicy="no-referrer" decoding="async" loading="lazy"><figcaption v-if="couple.is_sample">Sample photography</figcaption></figure></div>
        <div id="letter-details" class="letter-details"><slot/></div>
        <section v-if="gallery.length" class="letter-gallery"><p class="eyebrow">In photographs</p><h2>Little pieces <i>of us.</i></h2><div class="gallery-grid"><button class="crumpled-photo" v-for="photo in gallery" :key="photo.url" type="button" @click="showPhoto(photo)"><img :src="photo.url" :alt="photo.is_sample?'Temporary stock wedding photograph':photo.caption||'Wedding photograph'" referrerpolicy="no-referrer" decoding="async" loading="lazy"><small v-if="photo.is_sample">Sample</small><small v-else-if="photo.caption">{{ photo.caption }}</small></button></div></section>
        <section class="letter-signoff"><img v-if="artwork.closing" :src="artwork.closing.url" :alt="artwork.closing.is_sample?'Temporary stock wedding photograph':'Wedding photograph'" referrerpolicy="no-referrer" decoding="async" loading="lazy"><p class="eyebrow" v-if="artwork.closing?.is_sample">Sample photography</p><p>With love,</p><h2>Jericho <i>&amp; Camille</i></h2><button type="button" class="close-envelope" :disabled="closing" @click="closeEnvelope">Close the envelope <span aria-hidden="true">✧</span></button></section>
      </div>
      <dialog ref="dialog" class="photo-dialog" @close="activePhoto=null"><button type="button" @click="dialog.close()">Close ×</button><img v-if="activePhoto" :src="activePhoto.url" :alt="activePhoto.is_sample?'Temporary stock wedding photograph':activePhoto.caption||'Wedding photograph'" referrerpolicy="no-referrer"></dialog>
    </main>
    <div v-if="closing" class="closing-scene" role="status" aria-label="Closing the invitation">
      <div class="sealed-envelope closing-envelope" aria-hidden="true">
        <span class="envelope-back"></span>
        <span class="envelope-insert"><span>J <i>&amp;</i> C</span><small>With love</small></span>
        <span class="envelope-front"></span>
        <span class="envelope-fold">
          <svg class="lace" viewBox="0 0 540 340" preserveAspectRatio="none" aria-hidden="true">
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#c8c1b2" stroke-width="15" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 13"/>
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#fffef9" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 13"/>
            <path d="M5 8 L270 204 L535 8" fill="none" stroke="#ded9ce" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 5"/>
            <path d="M5 4 L270 197 L535 4" fill="none" stroke="#fefbf5" stroke-width="4"/>
          </svg>
          <span class="envelope-title"><small>A love letter from</small><i>Jericho &amp; Camille</i></span>
        </span>
        <span class="envelope-seal"><span class="seal-flourish">❦</span><i>J &amp; C</i></span>
        <span class="envelope-recipient" v-if="guest">For {{ guest }}</span>
        <span class="tap-label">Open the invitation</span>
      </div>
      <span class="closing-paper" aria-hidden="true"><span>Jericho &amp; Camille</span><i>With love</i></span>
    </div>
  </div>
</template>
<style>
html.invitation-locked,html.invitation-locked body{overflow:hidden}
@media(pointer:fine) and (prefers-reduced-motion:no-preference){html:not(.invitation-locked){scroll-behavior:smooth}}
</style>
<style scoped>
.experience{--ink:#302d28;--paper:#fbf9f4;--taupe:#9e8c76;color:var(--ink);min-height:100dvh;background:#e9e5dd;overflow:hidden}.sealed-scene,.story-screen{height:100dvh;min-height:0;width:100%;position:relative;background:radial-gradient(ellipse at 45% 28%,#fdfbf6,#e2dcd0);}.sealed-scene{display:grid;place-items:center;padding:24px}.sealed-envelope{display:block;position:relative;width:min(540px,85vw);aspect-ratio:1.58;background:none;border:0;border-radius:0;padding:0;perspective:1000px;isolation:isolate;color:#534a3d;transition:transform .5s;box-shadow:0 26px 65px #53442b35;transform:rotate(-3deg)}.sealed-envelope:hover{transform:rotate(0) translateY(-5px)}.sealed-envelope:disabled{cursor:default}.sealed-envelope span{margin:0}.envelope-back,.envelope-front,.envelope-fold{position:absolute;inset:0;background:#eee8dc;border:1px solid #c6b9a5}.envelope-insert{position:absolute;inset:8% 7%;background:#fffdf8;display:grid;place-content:center;font:clamp(2rem,7vw,4rem) Georgia,serif;box-shadow:0 0 20px #6f5f4920;transition:transform .7s .13s ease}.envelope-insert small{font:10px system-ui;letter-spacing:.2em;text-transform:uppercase}.envelope-front{background:linear-gradient(145deg,#faf7f0,#e2d7c5);clip-path:polygon(0 0,50% 57%,100% 0,100% 100%,0 100%)}.envelope-fold{background:linear-gradient(165deg,#f6f2e8,#e7ddcd);clip-path:polygon(0 0,100% 0,50% 62%);transform-origin:top;transition:transform .65s ease}.envelope-seal{position:absolute;top:55%;left:50%;transform:translate(-50%,-50%);display:grid;place-items:center;width:clamp(50px,12vw,75px);aspect-ratio:1;border-radius:47%;background:radial-gradient(circle at 35% 25%,#c3ae8d,#9b8261);border:4px double #e0c9a4;color:#fff9ed;font:italic 1.5rem Georgia,serif;box-shadow:1px 4px 6px #68564155;transition:opacity .3s,scale .3s}.envelope-recipient{position:absolute;bottom:12%;left:10%;right:10%;font:italic clamp(1rem,3.8vw,1.8rem) Georgia,serif;overflow-wrap:anywhere}.tap-label{position:absolute;top:calc(100% + 22px);left:0;right:0;letter-spacing:.18em;text-transform:uppercase;font-size:10px;animation:pulse 2.2s infinite}.opening .envelope-fold{transform:rotateX(175deg)}.opening .envelope-insert{transform:translateY(-50%)}.opening .envelope-seal{opacity:0;scale:1.2}.opening .tap-label{opacity:0;animation:none}@keyframes pulse{50%{opacity:.48}}
.story-screen{display:flex;flex-direction:column;padding:clamp(14px,3vw,32px) max(16px,env(safe-area-inset-left));gap:12px}.story-top,.story-nav{width:min(100%,880px);margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:8px}.story-top>span{font:italic 1rem Georgia,serif;letter-spacing:.06em}.subtle{background:none;color:var(--ink);font-size:.76rem;padding:.5rem;border-radius:0;text-decoration:underline;text-underline-offset:4px}.subtle:disabled{opacity:.35;cursor:default}.story-progress{display:flex;gap:6px;width:min(100%,880px);margin:0 auto}.story-progress span{height:3px;background:#cfc5b6;flex:1;transition:background .4s}.story-progress .done{background:#74644e}.story-frame{flex:1;min-height:0;display:grid;place-items:center;outline:none;overflow:auto}.chapter-layout{display:grid;grid-template-columns:1.05fr .95fr;align-items:center;gap:clamp(1rem,4vw,4rem);width:min(100%,880px);padding:8px 18px}.chapter-art{position:relative;isolation:isolate;display:grid;place-items:center;min-width:0;height:min(61dvh,540px)}.paper-scrap{position:absolute;inset:7% 9%;z-index:-1;background:#f8f5ee;clip-path:polygon(0 2%,21% 0,43% 2%,67% 0,100% 3%,98% 99%,75% 96%,51% 100%,23% 97%,0 100%)}.paper-scrap.one{transform:rotate(-9deg)}.paper-scrap.two{background:#cfc3b1;transform:rotate(8deg);inset:12% 13%}.chapter-number{position:absolute;top:0;left:1%;font:italic clamp(3rem,9vw,6rem) Georgia,serif;color:#9d8f7e77;z-index:-1}.story-photo{margin:0;width:73%;height:86%;display:flex;flex-direction:column;padding:9px;background:#fff;transform:rotate(-4deg);box-shadow:0 10px 25px #443b2b35}.bride .story-photo,.journey .story-photo{transform:rotate(4deg)}.story-photo img{width:100%;min-height:0;flex:1;object-fit:cover;object-position:50% 40%;filter:saturate(.65)}figcaption{font-size:.63rem;text-transform:uppercase;letter-spacing:.1em;text-align:center;padding:4px;color:#776d60}.detail-photo{position:absolute;bottom:0;right:1%;width:32%;margin:0;background:white;padding:5px;transform:rotate(9deg);box-shadow:0 6px 18px #443b2b44}.detail-photo img{width:100%;aspect-ratio:1;object-fit:cover;display:block}.paper-tape{position:absolute;top:5%;left:39%;width:24%;height:22px;background:#c9b58d99;transform:rotate(7deg);clip-path:polygon(2% 0,100% 3%,95% 99%,0 93%)}.art-monogram{font:italic 4rem Georgia,serif}.chapter-copy{min-width:0;text-align:left}.chapter-copy h1{font-size:clamp(3.4rem,7vw,6.5rem);line-height:.94;font-weight:400;margin:.5rem 0;letter-spacing:-.06em}.chapter-copy p:last-child{font:1.15rem/1.6 Georgia,serif;white-space:pre-line;overflow-wrap:anywhere}.chapter-rule{color:#a28e70;margin:.6rem 0}.story-nav{padding:4px 0 max(4px,env(safe-area-inset-bottom));font-size:.75rem}.next{border-radius:0;background:#373128;color:#fff;padding:.8rem 1rem;font-size:.8rem}.chapter-enter-active,.chapter-leave-active,.chapter-back-enter-active,.chapter-back-leave-active{transition:opacity .32s ease,transform .32s ease}.chapter-enter-from,.chapter-back-leave-to{opacity:0;transform:translateX(35px) rotate(2deg)}.chapter-leave-to,.chapter-back-enter-from{opacity:0;transform:translateX(-35px) rotate(-2deg)}
.opened-experience{width:min(850px,100%);margin:auto;padding:clamp(15px,4vw,40px) clamp(12px,4vw,32px) 36px;position:relative;outline:none}.opened-envelope{height:clamp(110px,25vw,205px);position:relative;isolation:isolate;margin:0 auto -34px;width:100%;color:#82705b}.open-flap{position:absolute;inset:0;background:linear-gradient(20deg,#c5b79f,#e7decd);clip-path:polygon(0 100%,50% 0,100% 100%)}.open-pocket{position:absolute;inset:45% 0 0;background:#d5c8b3;box-shadow:0 8px 15px #6c5a4025}.opened-envelope span{position:absolute;top:45%;left:50%;transform:translateX(-50%);font:italic 1.4rem Georgia,serif}.letter-sheet{position:relative;background:var(--paper);box-shadow:0 15px 50px #554a3530;padding:clamp(18px,6vw,58px);border:1px solid #ddd4c5;animation:letter-rise .75s ease both}.letter-sheet:before{content:'';position:absolute;inset:10px;border:1px solid #b4a58c55;pointer-events:none}.letter-heading{text-align:center;padding:2rem 0}.letter-heading h1{font:clamp(3rem,10vw,6.4rem)/.95 Georgia,serif;margin:1.4rem 0;letter-spacing:-.055em}.letter-heading h1 i{display:block}.letter-monogram{font:italic 2rem Georgia,serif;color:#9e8c76}.guest-salutation{font:italic 1.2rem Georgia,serif}.letter-message{font:1.2rem/1.6 Georgia,serif;max-width:37ch;margin:1rem auto;white-space:pre-line;overflow-wrap:anywhere}.letter-date{border-block:1px solid #c9bca8;padding:1rem .2rem;margin:2rem auto 1rem;max-width:400px;font:clamp(1.2rem,4vw,1.8rem) Georgia,serif}.letter-date small{display:block;font:12px system-ui;letter-spacing:.15em;margin-top:8px}.scroll-letter,.host-access{font-size:.75rem;display:inline-block;margin-top:1.5rem;letter-spacing:.06em}.letter-image{margin:1rem auto 2rem;max-width:530px;padding:8px;background:white;box-shadow:0 8px 25px #6d5a3920;transform:rotate(-1.6deg)}.letter-image img{display:block;width:100%;height:auto}.letter-details{scroll-margin:1rem}.letter-details :deep(.wedding-details){width:100%;margin:0 auto 1rem}.letter-details :deep(.detail-grid){gap:.65rem}.letter-details :deep(.reply--stationery){width:100%;box-sizing:border-box}.letter-gallery,.letter-signoff{text-align:center;padding:2rem 0}.letter-gallery h2,.letter-signoff h2{font-size:clamp(2rem,6vw,3.3rem)}.gallery-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.gallery-grid button{background:#fff;color:#706659;border-radius:0;padding:6px;box-shadow:0 4px 12px #6f604526;transform:rotate(-2deg)}.gallery-grid button:nth-child(even){transform:rotate(2deg)}.gallery-grid img{display:block;width:100%;aspect-ratio:1;object-fit:cover}.gallery-grid small{font-size:.65rem}.letter-signoff img{width:min(100%,380px);max-height:380px;object-fit:contain}.host-access{display:block}.photo-dialog{background:#fbf9f4;border:0;max-width:92vw;max-height:90dvh;padding:12px}.photo-dialog::backdrop{background:#28231de0}.photo-dialog img{display:block;max-width:100%;max-height:73dvh;object-fit:contain;margin-top:8px}.photo-dialog button{display:block;margin-left:auto}@keyframes letter-rise{from{opacity:0;transform:translateY(50px)}to{opacity:1;transform:none}}
@media(max-width:680px){.chapter-layout{grid-template-columns:1fr;gap:8px;padding:4px 8px;max-width:420px}.chapter-art{height:min(42dvh,350px)}.chapter-copy{text-align:center}.chapter-copy h1{font-size:clamp(2.7rem,11vw,4rem)}.chapter-copy p:last-child{font-size:1rem;margin:.3rem 0;line-height:1.35}.chapter-copy .eyebrow{margin:.3rem 0}.chapter-rule{margin:.3rem 0}.story-screen{gap:7px}.story-top>span{font-size:.85rem}.story-nav .next{padding:.7rem .75rem}.letter-sheet{padding:22px 15px}.letter-sheet:before{inset:6px}.letter-heading{padding:1.5rem .25rem}.letter-heading h1{font-size:clamp(3rem,12vw,5rem)}}
@media(max-height:520px) and (min-width:600px){.chapter-art{height:55dvh}.chapter-copy h1{font-size:2.8rem}.chapter-copy p:last-child{font-size:.95rem}.story-screen{padding:10px 18px;gap:6px}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}}

/* Portrait oil-painted stationery, with native document scrolling. */
.experience{background:#e5dfd1 url('/wedding-samples/floral-background.webp') center top/cover fixed no-repeat;position:relative}
.experience::before{content:'';position:fixed;inset:0;pointer-events:none;z-index:0;opacity:.12;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.75' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Cpath fill='%23877b66' filter='url(%23n)' d='M0 0h160v160H0z'/%3E%3C/svg%3E")}
.sealed-scene{background:transparent;position:relative;min-height:100svh;padding:20px}
.sealed-envelope{width:min(570px,90vw);aspect-ratio:1.53;transform:none;box-shadow:0 16px 28px #29281a55,0 1px 3px #61594445;isolation:isolate;color:#665e4e;border-radius:3px}
.sealed-envelope:hover{transform:translateY(-3px)}
.envelope-back,.envelope-front,.envelope-fold{border-color:#d6cfc0;background-color:#f9f6ef;border-radius:3px}
.envelope-front{background:linear-gradient(139deg,#ede8df 0%,#f9f6f0 48%,#f4efe6 100%);clip-path:none}
.envelope-front::before,.envelope-front::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,#fdfbf6,#eee8de);clip-path:polygon(0 0,52% 58%,0 100%);filter:drop-shadow(1px 1px 1px #c6b9a8)}
.envelope-front::after{transform:scaleX(-1)}
.envelope-insert{z-index:1;background:#fffdf7;color:#675e50}
.envelope-front{z-index:2}
.envelope-fold{z-index:3;clip-path:none;background:none;border:0;transform-origin:top;transition:transform .72s cubic-bezier(.2,.7,.2,1);filter:drop-shadow(0 2px 2px #a69b8b55)}
.envelope-fold::before{content:'';position:absolute;inset:0;background:linear-gradient(165deg,#fffdf8,#f4efe6);clip-path:polygon(0 0,100% 0,50% 62%)}
.lace{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;opacity:.95}
.envelope-title{position:absolute;top:7%;left:12%;right:12%;text-align:center;display:grid;gap:2px;color:#746b5b}
.envelope-title small,.tap-label{font:clamp(8px,2.25vw,13px) Georgia,serif;text-transform:uppercase;letter-spacing:.11em}
.envelope-title i{font:italic clamp(22px,5.7vw,40px) 'Snell Roundhand','URW Chancery L','Brush Script MT',Georgia,serif;line-height:1.15}
.envelope-seal{z-index:4;top:59%;width:clamp(50px,15vw,84px);aspect-ratio:.86;border-radius:49% 51% 46% 54%;border:4px double #d9d0be;background:radial-gradient(ellipse at 35% 25%,#fdfbf3,#e0d8c9);color:#a29a8b;box-shadow:1px 3px 6px #65594745;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0;text-shadow:1px 1px 0 #fff;transition:opacity .3s,scale .3s}
.envelope-seal i{font:italic clamp(10px,2.7vw,16px) Georgia,serif}.seal-flourish{font:clamp(15px,4vw,23px) Georgia,serif;line-height:1}
.envelope-recipient{z-index:3;bottom:20%;font:italic clamp(10px,2.8vw,16px) Georgia,serif}
.tap-label{z-index:3;top:auto;bottom:7%;animation:none;color:#746b5b}
.opening .envelope-fold{transform:rotateX(178deg);z-index:0}.opening .envelope-insert{transform:translateY(-52%)}.opening .envelope-title{opacity:0}.opening .envelope-seal{opacity:0}
.scroll-story{position:relative;width:100%;outline:none;background:rgba(249,246,237,.82)}
.scroll-story .story-top{position:sticky;top:0;z-index:6;display:grid;grid-template-columns:1fr auto;width:100%;max-width:none;background:rgba(250,247,240,.94);backdrop-filter:blur(8px);padding:14px clamp(16px,5vw,48px) 12px;gap:8px;box-shadow:0 1px 0 #b8ac9940}
.chapter-counter{font:11px system-ui;letter-spacing:.13em;color:#756b5b}
.scroll-story .story-progress{grid-column:1/-1;width:100%;max-width:none;margin:0}
.story-chapter{position:relative;min-height:calc(100svh - 62px);display:grid;place-items:center;align-content:center;padding:clamp(22px,5vw,50px) 14px 65px;scroll-margin-top:62px;border-bottom:1px solid #b5a88f40;overflow:clip}
.story-chapter:nth-of-type(even){background:#f7f4ed75}
.story-chapter .chapter-layout{margin:auto;min-width:0}
.story-chapter .chapter-art{transform:translateY(var(--drift,0px))}
.story-chapter .chapter-copy,.story-chapter .chapter-art{transition:opacity .85s ease,translate .85s cubic-bezier(.2,.8,.2,1)}
@supports (animation-timeline:view()){.story-chapter .chapter-copy{animation:chapter-in linear both;animation-timeline:view();animation-range:entry 0% entry 75%}.story-chapter .chapter-art{animation:chapter-in linear both;animation-timeline:view();animation-range:entry 0% entry 65%}}
.story-chapter.revealed .story-photo{animation:photo-arrive .8s cubic-bezier(.2,.75,.2,1) both}
@keyframes chapter-in{from{opacity:.25;translate:0 32px}to{opacity:1;translate:0 0}}
@keyframes photo-arrive{from{opacity:.4;translate:0 26px}to{opacity:1;translate:0 0}}
.scroll-cue{position:absolute;bottom:13px;left:0;right:0;text-align:center;margin:0;color:#756c5d;font-size:10px;letter-spacing:.15em;text-transform:uppercase;pointer-events:none}.scroll-cue span{display:block;font-size:23px;line-height:1.25;animation:scroll-drift 1.8s ease-in-out infinite}@keyframes scroll-drift{50%{translate:0 5px}}
.opened-experience{position:relative;background:transparent;padding-top:clamp(20px,5vw,52px)}
.letter-sheet{background:linear-gradient(135deg,#fffdf8,#f7f3e9);border-color:#d4cbbb}
.opened-envelope .open-flap{background:linear-gradient(20deg,#d5cbb9,#f7f2e9)}
.opened-envelope .open-pocket{background:#e4dbcd}
.close-envelope{display:block;margin:2rem auto .25rem;border:1px solid #b9ad97;border-radius:0;background:transparent;color:#5d5548;padding:14px 22px;font:italic 1rem Georgia,serif;transition:background .2s}.close-envelope:hover{background:#e9e1d2}.close-envelope span{margin-left:.4em}
.closing-scene{position:fixed;inset:0;z-index:30;display:grid;place-items:center;background:#e5dfd1 url('/wedding-samples/floral-background.webp') center/cover no-repeat;animation:closing-fade .25s ease both;perspective:1000px}
.closing-envelope{position:relative;grid-area:1/1;z-index:2;pointer-events:none}
.closing-envelope .envelope-fold{animation:fold-shut 1.9s ease both}.closing-envelope .envelope-seal{animation:seal-back 1.9s ease both}.closing-envelope .envelope-title,.closing-envelope .tap-label,.closing-envelope .envelope-recipient{animation:seal-back 1.9s ease both}
.closing-paper{grid-area:1/1;z-index:3;display:grid;place-content:center;text-align:center;width:min(470px,74vw);height:min(430px,60vh);background:#fffdf8;border:1px solid #c9bdab;box-shadow:0 4px 24px #554a3530;font:italic clamp(18px,5vw,28px) Georgia,serif;transform-origin:center top;animation:paper-fold 1.9s ease both;color:#766b5b;pointer-events:none}
.closing-paper i{font-size:.55em;margin-top:10px}
@keyframes closing-fade{from{opacity:0}to{opacity:1}}
@keyframes paper-fold{0%{opacity:1;transform:translateY(-38%) rotateX(0) scale(1)}26%{transform:translateY(-36%) rotateX(48deg) scale(.82,.58)}52%{opacity:1;transform:translateY(-14%) rotateX(0) scale(.70,.25)}66%,100%{opacity:0;transform:translateY(18%) scale(.55,.12)}}
@keyframes fold-shut{0%,50%{transform:rotateX(178deg);z-index:0}85%,100%{transform:rotateX(0);z-index:3}}
@keyframes seal-back{0%,70%{opacity:0}95%,100%{opacity:1}}
@media(max-width:680px){.story-chapter{padding:20px 12px 62px;min-height:calc(100svh - 62px)}.story-chapter .chapter-art{height:min(47svh,390px)}.chapter-copy{padding:8px 8px 0}.experience{background-size:auto 100svh;background-repeat:repeat-y}.sealed-envelope{width:min(570px,90vw)}}
@media(prefers-reduced-motion:reduce){.story-chapter .chapter-art{transform:none}.story-chapter .chapter-copy,.story-chapter .chapter-art,.story-chapter.revealed .story-photo,.scroll-cue span,.closing-paper,.closing-envelope .envelope-fold,.closing-envelope .envelope-seal{animation:none!important;transition:none!important}}


/* Coordinated reveal and independently damped scroll movement. */
.experience{--ease-out:cubic-bezier(.16,1,.3,1);--ease-fold:cubic-bezier(.65,0,.22,1);overflow:clip}
.envelope-fold{transition:transform .82s var(--ease-fold),opacity .35s ease}
.envelope-insert{transition:transform .78s .38s var(--ease-out)}
.envelope-seal{transition:opacity .25s ease,scale .4s var(--ease-out)}
.opening .envelope-fold{z-index:3;transform:rotateX(178deg)}
.opening .envelope-title{transition:opacity .18s ease}
.story-chapter .chapter-copy,.story-chapter .chapter-art{animation:none;transition:none}
.story-chapter .chapter-art{transform:translate3d(0,var(--drift,0px),0)}
.story-chapter.revealed .chapter-copy{animation:copy-reveal .95s .12s var(--ease-out) both}
.story-chapter.revealed .story-photo{animation:crumple-unfold 1.12s var(--ease-out) both}
.story-chapter.revealed .detail-photo{animation:detail-unfold .95s .16s var(--ease-out) both}
@keyframes copy-reveal{from{opacity:0;transform:translate3d(0,18px,0)}to{opacity:1;transform:none}}
@keyframes crumple-unfold{0%{opacity:0;translate:0 28px;scale:.88 .82;rotate:8deg;clip-path:polygon(12% 10%,85% 4%,100% 30%,92% 85%,68% 98%,8% 89%,0 48%)}65%{opacity:1;translate:0 -3px;scale:1.018 1.01;rotate:-1deg;clip-path:polygon(0 0,100% 0,100% 25%,100% 100%,65% 100%,0 100%,0 50%)}100%{opacity:1;translate:0 0;scale:1;rotate:0;clip-path:polygon(0 0,100% 0,100% 25%,100% 100%,65% 100%,0 100%,0 50%)}}
@keyframes detail-unfold{from{opacity:0;translate:0 16px;scale:.9;rotate:6deg}to{opacity:1;translate:0 0;scale:1;rotate:0}}
.crumpled-photo{isolation:isolate;background-color:#fdfaf3;background-image:url('/wedding-samples/crumpled-paper.svg');background-size:100% 100%;box-shadow:1px 5px 8px #3b302225,0 18px 35px #3b30221c}
.letter-image.crumpled-photo,.gallery-grid .crumpled-photo{position:relative}
.crumpled-photo::after{content:'';position:absolute;inset:0;z-index:2;background:url('/wedding-samples/crumpled-paper.svg') center/100% 100% no-repeat;mix-blend-mode:multiply;opacity:.31;pointer-events:none}
.story-chapter.revealed .crumpled-photo::after{animation:crease-soften 1.12s var(--ease-out) both}
@keyframes crease-soften{from{opacity:.82}to{opacity:.31}}
.letter-sheet{animation:letter-rise .95s var(--ease-out) both}
.closing-envelope .envelope-fold{animation:fold-shut 2.1s var(--ease-fold) both}
.closing-envelope .envelope-seal,.closing-envelope .envelope-title,.closing-envelope .tap-label,.closing-envelope .envelope-recipient{animation:seal-back 2.1s var(--ease-out) both}
.closing-paper{animation:paper-fold 2.1s var(--ease-fold) both}
@media(min-width:1050px){.ring-visible .story-chapter .chapter-layout{width:min(calc(100% - 170px),880px);margin-left:max(155px,calc((100% - 880px)/2));margin-right:auto}.ring-visible .opened-experience{width:min(850px,calc(100% - 210px));margin-left:max(175px,calc((100% - 850px)/2));margin-right:auto}}
@media(max-width:680px){.ring-visible .story-chapter .chapter-layout{padding-left:24px}.story-chapter .chapter-copy{padding-left:10px}.crumpled-photo::after{opacity:.25}}
@media(prefers-reduced-motion:reduce){.story-chapter.revealed .chapter-copy,.story-chapter.revealed .story-photo,.story-chapter.revealed .detail-photo,.story-chapter.revealed .crumpled-photo::after{animation:none!important}.story-chapter .chapter-art{transform:none!important}.crumpled-photo::after{opacity:.25}}


/* Keep ornaments in the margin; flowers sit behind the photo, not on faces. */
.floral-backdrop{position:absolute;inset:0;pointer-events:none;z-index:-1;overflow:visible}
.flower-spray{position:absolute;width:clamp(96px,37%,186px);height:auto;filter:drop-shadow(0 5px 5px #564c2c25);opacity:.95}
.spray-top{right:1%;top:0;transform:rotate(24deg)}
.spray-bottom{left:0;bottom:1%;transform:rotate(205deg)}
.scattered-petal{position:absolute;width:clamp(11px,3.2%,23px);aspect-ratio:1.35;background:radial-gradient(ellipse at 28% 23%,#fff 0%,#f8f5eb 45%,#d5cdbb 100%);border-radius:80% 20% 75% 30%;box-shadow:1px 2px 3px #887b6026;opacity:.9}
.petal-1{left:6%;top:29%;rotate:-35deg}.petal-2{left:12%;top:45%;rotate:24deg}.petal-3{right:6%;top:44%;rotate:82deg}.petal-4{right:9%;bottom:19%;rotate:145deg}.petal-5{left:24%;bottom:2%;rotate:-75deg}.petal-6{right:24%;top:2%;rotate:34deg}
.story-chapter.revealed .spray-top{animation:flower-emerge 1.2s .08s var(--ease-out) both}
.story-chapter.revealed .spray-bottom{animation:flower-emerge 1.3s .14s var(--ease-out) both}
.story-chapter.revealed .scattered-petal{animation:petal-emerge 1s .25s var(--ease-out) both}
@keyframes flower-emerge{from{opacity:0;scale:.82;translate:0 13px}to{opacity:.95;scale:1;translate:0 0}}
@keyframes petal-emerge{from{opacity:0;scale:.55;translate:0 12px}to{opacity:.9;scale:1;translate:0 0}}
.letter-photo-garden{position:relative;isolation:isolate;max-width:550px;margin:2rem auto}
.letter-floral{position:absolute;width:34%;height:auto;z-index:-1;pointer-events:none;filter:drop-shadow(0 3px 5px #66543520)}
.letter-floral.left{left:-7%;bottom:-4%;transform:rotate(205deg)}
.letter-floral.right{right:-7%;top:-5%;transform:rotate(28deg)}
.letter-photo-garden .letter-image{margin:0 auto;width:88%}
.gallery-grid{position:relative;isolation:isolate}
.gallery-grid::before,.gallery-grid::after{content:'';position:absolute;z-index:-1;width:38%;aspect-ratio:1;background:url('/wedding-samples/white-floral-spray.svg') center/contain no-repeat;pointer-events:none}
.gallery-grid::before{top:-12px;right:-8px;rotate:27deg}.gallery-grid::after{bottom:-12px;left:-8px;rotate:205deg}
@media(max-width:680px){.ring-visible .story-chapter .chapter-layout{padding-left:12px}.flower-spray{width:32%;min-width:85px}.spray-top{right:0;top:1%}.spray-bottom{left:0;bottom:1%}.letter-floral.left{left:-4%}.letter-floral.right{right:-4%}}
@media(prefers-reduced-motion:reduce){.story-chapter.revealed .flower-spray,.story-chapter.revealed .scattered-petal{animation:none!important}}


/* The flap opens first; the letter clears the pocket and rises in front. */
.sealed-scene .sealed-envelope{overflow:visible}
.sealed-scene .envelope-insert{inset:6% 7%;z-index:1;align-content:center;justify-items:center;gap:clamp(4px,1vw,10px);font:clamp(15px,4.7vw,32px)/1.15 Georgia,serif;border:1px solid #e0d6c5;outline:1px solid #c9bca355;outline-offset:-8px;padding:10px;color:#6d6250;backface-visibility:hidden}
.sealed-scene .envelope-insert small{font:clamp(7px,2vw,11px)/1.25 Georgia,serif;letter-spacing:.09em;text-transform:uppercase}
.sealed-scene .opening .envelope-fold{animation:flap-release .62s var(--ease-fold) both;transition:none}
.sealed-scene .opening .envelope-insert{animation:letter-extract 1.45s linear both;transition:none}
.sealed-scene .opening .envelope-seal{opacity:0}
.sealed-scene .opening .envelope-recipient,.sealed-scene .opening .tap-label{opacity:0;transition:opacity .18s ease}
@keyframes flap-release{0%{transform:rotateX(0);z-index:3}55%{transform:rotateX(115deg);z-index:3}100%{transform:rotateX(178deg);z-index:0}}
@keyframes letter-extract{
  0%,38%{transform:translate3d(0,0,0);z-index:1;opacity:1;animation-timing-function:cubic-bezier(.2,.75,.25,1)}
  62%{transform:translate3d(0,-69%,0);z-index:1;opacity:1}
  63%{transform:translate3d(0,-70%,0);z-index:5;opacity:1;animation-timing-function:cubic-bezier(.16,1,.3,1)}
  88%,100%{transform:translate3d(0,-32%,0) scale(1.08);z-index:5;opacity:1}
}
.is-opening .sealed-envelope{animation:envelope-settle 1.45s var(--ease-out) both}
@keyframes envelope-settle{0%,38%{translate:0 0}88%,100%{translate:0 7%}}
/* One background layer; no full-screen noise filter or live header blur. */
.experience{background:#e5dfd1;isolation:isolate}
.experience::before{background:#e5dfd1 url('/wedding-samples/floral-background.webp') center/cover no-repeat;opacity:1;z-index:-1;filter:none}
.scroll-story .story-top{background:#faf7f0;backdrop-filter:none}
.scroll-cue span{animation:none}
.crumpled-photo::after{mix-blend-mode:normal;opacity:.13;animation:none!important}
.story-chapter.revealed .crumpled-photo::after{opacity:.13}
.story-chapter.revealed .story-photo{animation:photo-light-unfold .78s var(--ease-out) both;clip-path:none}
@keyframes photo-light-unfold{0%{opacity:0;translate:0 18px;scale:.94 .91;rotate:4deg}100%{opacity:1;translate:0 0;scale:1;rotate:0}}
.story-chapter.revealed .detail-photo{animation-duration:.72s}
.story-chapter.revealed .chapter-copy{animation-duration:.65s}
.story-chapter.revealed .flower-spray,.story-chapter.revealed .scattered-petal{animation:none}
.flower-spray,.letter-floral{filter:none}
@media(pointer:coarse),(max-width:680px){
  .experience{background-size:auto}
  .story-chapter .chapter-art{transform:none!important}
  .story-chapter.revealed .story-photo{animation-duration:.58s}
  .story-chapter.revealed .chapter-copy{animation-duration:.5s}
  .story-chapter.revealed .detail-photo{animation-duration:.55s}
  .story-photo,.detail-photo,.letter-image,.gallery-grid button{box-shadow:0 4px 12px #443b2b26}
  .crumpled-photo::after,.story-chapter.revealed .crumpled-photo::after{opacity:.10}
  .sealed-scene .envelope-front::before,.sealed-scene .envelope-front::after,.sealed-scene .envelope-fold{filter:none}
}
@media(prefers-reduced-motion:reduce){.sealed-scene .opening .envelope-insert,.sealed-scene .opening .envelope-fold,.is-opening .sealed-envelope,.story-chapter.revealed .story-photo{animation:none!important}}

</style>
