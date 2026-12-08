<script setup>
import { computed, ref, onMounted, onBeforeUnmount, nextTick } from 'vue';
const props = defineProps({ wedding: Object, section: String, guest: String, confirmed: Boolean });
const root = ref(null);
const hero = ref(null);
const opened = ref(false);
const lightbox = ref(null);
const activePhoto = ref(null);
const clock = ref(Date.now());
const photos = computed(() => props.wedding.artwork || {});
const memories = computed(() => ['memory_1','memory_2','memory_3'].map(key => photos.value[key]).filter(Boolean));
const gallery = computed(() => ['gallery_1','gallery_2','gallery_3','gallery_4'].map(key => photos.value[key]).filter(Boolean));
const heroPhoto = computed(() => {
  const collage = photos.value.collage;
  if (collage && !collage.is_sample) return collage;
  return props.wedding.photo_url ? {url:props.wedding.photo_url,caption:'Jericho and Camille'} : collage || null;
});
const target = computed(() => props.wedding.wedding_date ? new Date(props.wedding.wedding_date+'T'+(props.wedding.ceremony_time || '09:00')+':00+08:00').getTime() : NaN);
const remaining = computed(() => Math.max(0,Math.floor((target.value-clock.value)/1000)));
const countdown = computed(() => [Math.floor(remaining.value/86400),Math.floor(remaining.value/3600)%24,Math.floor(remaining.value/60)%60,remaining.value%60]);
const dateText = computed(() => props.wedding.wedding_date ? new Intl.DateTimeFormat('en-US',{dateStyle:'long',timeZone:'Asia/Manila'}).format(new Date(props.wedding.wedding_date+'T12:00:00+08:00')) : 'Date to follow');
let observer, timer, openingTimer;
const motion = () => !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
function openInvitation(skip = false) {
  const alreadyOpened = opened.value;
  opened.value = true;
  window.clearTimeout(openingTimer);
  const reveal = () => {
    hero.value?.focus({preventScroll:true});
    hero.value?.scrollIntoView({behavior:skip || !motion() ? 'instant' : 'smooth',block:'start'});
  };
  nextTick(() => {
    if (skip || alreadyOpened || !motion()) reveal();
    else openingTimer = window.setTimeout(reveal, 750);
  });
}
function showPhoto(photo) {
  activePhoto.value = photo;
  nextTick(() => lightbox.value?.showModal());
}
onMounted(() => {
  if (props.section === 'story') timer = window.setInterval(() => { clock.value = Date.now(); },1000);
  if (!motion() || !('IntersectionObserver' in window)) return;
  observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      const el = entry.target;
      el.animate([{opacity:.25,transform:'translateY(34px) rotate(-2deg)'},{opacity:1,transform:'none'}],{duration:850,easing:'cubic-bezier(.2,.8,.2,1)',fill:'both',delay:Number(el.dataset.delay || 0)});
      observer.unobserve(el);
    });
  },{threshold:.15});
  root.value?.querySelectorAll('[data-reveal]').forEach(el => observer.observe(el));
});
onBeforeUnmount(() => { observer?.disconnect(); window.clearTimeout(openingTimer); if(timer) window.clearInterval(timer); });
</script>
<template>
  <div ref="root" class="wedding-art">
    <template v-if="section === 'hero'">
      <section class="envelope-scene" :class="{ 'is-open': opened }" aria-label="Open your invitation">
        <p class="eyebrow">A letter, with love</p>
        <p v-if="guest" class="recipient">For {{ guest }}</p>
        <button class="envelope" type="button" aria-label="Open wedding invitation" :aria-expanded="opened" @click="openInvitation()">
          <span class="envelope-card"><i>J &amp; C</i><small>You're invited</small></span>
          <span class="envelope-pocket"></span><span class="envelope-flap"></span><span class="wax">JC</span>
        </button>
        <button class="open-cta" type="button" @click="openInvitation()">{{ opened ? 'Invitation opened' : 'Open invitation' }}</button>
        <button class="skip" type="button" @click="openInvitation(true)">Skip opening animation</button>
      </section>
      <section ref="hero" tabindex="-1" class="collage-hero" aria-labelledby="couple-names">
        <div class="collage-caption" data-reveal><p class="eyebrow">Together, forever begins</p><h1 id="couple-names">Jericho <i>&amp; Camille</i></h1><p>{{ dateText }}</p></div>
        <div class="collage-stage" :class="{ 'has-cutouts': photos.bride || photos.groom }">
          <span class="paper-fragment fragment-one" aria-hidden="true"></span><span class="paper-fragment fragment-two" aria-hidden="true"></span>
          <figure v-if="heroPhoto" class="hero-artwork" data-reveal data-delay="80"><img :src="heroPhoto.url" :alt="heroPhoto.caption || 'Jericho and Camille wedding artwork'" fetchpriority="high"></figure>
          <figure v-if="photos.bride" class="cutout bride" data-reveal data-delay="160"><img :src="photos.bride.url" :alt="photos.bride.caption || 'Bride portrait'"></figure>
          <figure v-if="photos.groom" class="cutout groom" data-reveal data-delay="240"><img :src="photos.groom.url" :alt="photos.groom.caption || 'Groom portrait'"></figure>
          <div v-if="!heroPhoto && !photos.bride && !photos.groom" class="monogram" aria-hidden="true">J<span>&amp;</span>C</div>
        </div>
        <p class="handwritten" data-reveal>the beginning of always.</p>
      </section>
    </template>
    <template v-else-if="section === 'story'">
      <section v-if="memories.length" class="memory-section"><p class="eyebrow">Little pieces of us</p><h2>Our <i>memories.</i></h2><div class="polaroids">
        <button v-for="(photo,i) in memories" :key="photo.url" class="polaroid" type="button" data-reveal :data-delay="i*100" @click="showPhoto(photo)"><img :src="photo.url" :alt="photo.caption || 'Wedding memory'" loading="lazy"><span v-if="photo.caption">{{ photo.caption }}</span></button>
      </div></section>
      <section class="save-date" data-reveal><p class="eyebrow">Save the date</p><h2>{{ dateText }}</h2><div v-if="Number.isFinite(target) && remaining > 0" class="countdown" aria-label="Countdown to the ceremony"><div v-for="(item,i) in countdown" :key="i"><strong>{{ String(item).padStart(2,'0') }}</strong><small>{{ ['Days','Hours','Minutes','Seconds'][i] }}</small></div></div></section>
      <section v-if="gallery.length" class="memory-section"><p class="eyebrow">In photographs</p><h2>Our <i>gallery.</i></h2><div class="polaroids gallery">
        <button v-for="(photo,i) in gallery" :key="photo.url" class="polaroid" type="button" data-reveal :data-delay="i*90" @click="showPhoto(photo)"><img :src="photo.url" :alt="photo.caption || 'Couple photograph'" loading="lazy"><span v-if="photo.caption">{{ photo.caption }}</span></button>
      </div></section>
      <dialog ref="lightbox" class="photo-lightbox" @close="activePhoto = null"><button type="button" @click="lightbox.close()" aria-label="Close photograph">Close ×</button><img v-if="activePhoto" :src="activePhoto.url" :alt="activePhoto.caption || 'Wedding photograph'"><p v-if="activePhoto?.caption">{{ activePhoto.caption }}</p></dialog>
    </template>
    <section v-else-if="section === 'closing'" class="closing-art" data-reveal>
      <img v-if="photos.closing" :src="photos.closing.url" :alt="photos.closing.caption || 'Jericho and Camille'" loading="lazy">
      <p class="eyebrow">With all our love</p><h2>We can't wait to<br><i>celebrate with you.</i></h2><p class="handwritten">Jericho &amp; Camille</p>
    </section>
  </div>
</template>
<style scoped>
.wedding-art{width:100%;min-width:0;color:#35322e}.envelope-scene,.collage-hero,.memory-section,.save-date,.closing-art{text-align:center;padding:clamp(2rem,7vw,5rem) 1rem;position:relative}.envelope-scene{background:radial-gradient(ellipse at 35% 20%,#fff,#f0ede6);overflow:hidden}.recipient{font:italic 1.2rem var(--serif)}.envelope{position:relative;display:block;width:min(340px,92%);aspect-ratio:1.55;margin:2rem auto;background:#f4f0e6;border:1px solid #ded6c7;border-radius:1px;box-shadow:0 15px 40px #8c7d6130;padding:0;perspective:700px;color:#62584b}.envelope-card{position:absolute;display:grid;place-content:center;inset:8% 7%;background:#fffdf7;border:1px solid #d6cbbb;transition:transform .75s ease;box-shadow:0 2px 12px #76695622}.envelope-card i{font:italic 2rem var(--serif)}.envelope-card small{font-size:.65rem;letter-spacing:.12em;text-transform:uppercase}.envelope-pocket,.envelope-flap{position:absolute;inset:0}.envelope-pocket{background:linear-gradient(135deg,#f3eee4,#e0d7c7);clip-path:polygon(0 0,50% 54%,100% 0,100% 100%,0 100%)}.envelope-flap{background:#ece5d7;clip-path:polygon(0 0,100% 0,50% 56%);transform-origin:top;transition:transform .7s ease;filter:drop-shadow(0 1px 1px #b1a48c)}.wax{position:absolute;top:46%;left:50%;transform:translate(-50%,-50%);border-radius:50%;background:#dad0bd;border:2px double #b7aa94;box-shadow:0 2px 4px #75675033;width:45px;height:45px;display:grid;place-items:center;font:italic 1.2rem var(--serif);transition:opacity .3s}.is-open .envelope-flap{transform:rotateX(170deg)}.is-open .envelope-card{transform:translateY(-33%)}.is-open .wax{opacity:0}.open-cta{display:block;margin:auto;border-radius:0;background:#39362f}.skip{display:block;margin:.5rem auto;background:none;color:#5f554a;font-size:.8rem;text-decoration:underline}.collage-hero{background:#faf9f6;overflow:hidden;scroll-margin:1rem}.collage-caption h1{font-size:clamp(2.8rem,9vw,6.8rem);margin:.6rem 0;line-height:.95}.collage-caption h1 i{display:block;font-weight:400}.collage-caption>p:last-child{letter-spacing:.12em}.collage-stage{position:relative;isolation:isolate;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:1rem;margin:1.5rem auto;max-width:800px;min-height:160px}.paper-fragment{position:absolute;z-index:-1;width:64%;height:75%;background:#e9e3d8;clip-path:polygon(0 4%,13% 0,27% 4%,41% 0,60% 3%,80% 0,100% 4%,98% 96%,76% 100%,53% 96%,31% 100%,0 96%)}.fragment-one{transform:rotate(-7deg);left:4%}.fragment-two{background:#e1d9cb;right:4%;transform:rotate(8deg)}.hero-artwork{margin:0;max-width:min(100%,550px);position:relative;background:white;padding:clamp(.3rem,1vw,.75rem);box-shadow:0 9px 30px #3d322a20}.hero-artwork img{display:block;width:100%;height:auto;object-fit:contain}.cutout{margin:0;width:42%;max-width:290px;filter:drop-shadow(0 8px 7px #30271d22)}.cutout img{display:block;width:100%;max-height:440px;object-fit:contain}.has-cutouts .hero-artwork{flex-basis:100%;max-width:400px}.bride{transform:rotate(-4deg)}.groom{transform:rotate(4deg)}.monogram{font:italic clamp(5rem,17vw,10rem) var(--serif);color:#766b5d}.monogram span{font-size:.55em}.handwritten{font:italic clamp(1.4rem,4vw,2.1rem) var(--serif);color:#827564;margin:.5rem 0}.memory-section{background:#f5f2eb;margin:1rem 0}.memory-section h2,.closing-art h2,.save-date h2{font-size:clamp(2.4rem,6vw,4.4rem)}.polaroids{display:flex;flex-wrap:wrap;justify-content:center;gap:clamp(.7rem,3vw,1.5rem);margin:2rem auto;max-width:850px}.polaroid{width: min(42%,225px);padding:.55rem .55rem 1.2rem;border-radius:0;background:white;color:#51473b;box-shadow:0 8px 18px #41392b20;transform:rotate(-3deg);font:italic 1rem var(--serif)}.polaroid:nth-child(even){transform:rotate(3deg)}.polaroid img{width:100%;aspect-ratio:1;object-fit:cover;display:block;margin-bottom:.6rem}.polaroid span{overflow-wrap:anywhere}.save-date{border-block:1px solid #ded6c8;background:#fffdf9}.countdown{display:flex;justify-content:center;gap:clamp(.5rem,3vw,2rem);flex-wrap:wrap}.countdown div{display:grid;min-width:54px}.countdown strong{font:clamp(1.8rem,6vw,3rem) var(--serif);font-variant-numeric:tabular-nums}.countdown small{text-transform:uppercase;letter-spacing:.09em;font-size:.61rem}.closing-art{background:#f6f3ee}.closing-art img{width:min(100%,500px);max-height:520px;object-fit:contain;box-shadow:0 8px 25px #41392b20;margin-bottom:1.5rem}.photo-lightbox{border:0;max-width:90vw;max-height:90vh;padding:1rem;background:#fffdf8;color:#333}.photo-lightbox::backdrop{background:#25211dd9}.photo-lightbox img{display:block;max-width:100%;max-height:70vh;object-fit:contain;margin-top:.75rem}.photo-lightbox button{display:block;margin-left:auto}.photo-lightbox p{margin-bottom:0}@media(max-width:420px){.envelope-scene,.collage-hero,.memory-section,.save-date,.closing-art{padding:2rem .75rem}.polaroid{width:44%;padding:.35rem .35rem .8rem}.polaroids{gap:.6rem}.polaroid span{font-size:.85rem}}@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
</style>
