<script setup>
import { ref } from 'vue';
import WeddingExperience from './WeddingExperience.vue';
import PhotoSettings from './PhotoSettings.vue';

const props = defineProps({ screen: String, data: Object, csrf: String, errors: Array, old: Object, notice: String });
const opened = ref(null);
const guestPage = props.screen === 'home' || props.screen === 'invitation';
const fields = [
  ['wedding_date', 'Wedding date', 'date'], ['ceremony_time', 'Ceremony time', 'time'],
  ['ceremony_venue', 'Ceremony venue'], ['ceremony_address', 'Ceremony address'],
  ['reception_time', 'Reception time', 'time'], ['reception_venue', 'Reception venue'],
  ['reception_address', 'Reception address'], ['motif', 'Wedding motif'], ['dress_code', 'Dress code'],
  ['rsvp_deadline', 'RSVP deadline', 'date'], ['contact_name', 'Contact person'],
  ['contact_phone', 'Contact number', 'tel'], ['contact_email', 'Contact email', 'email'],
  ['schedule', 'Wedding program', 'textarea'], ['guest_notes', 'Guest reminders / other details', 'textarea'],
  ['story_groom', 'Chapter 1 — Groom story', 'textarea'], ['story_bride', 'Chapter 2 — Bride story', 'textarea'],
  ['story_beginning', 'Chapter 3 — How it began', 'textarea'], ['story_journey', 'Chapter 4 — Our journey', 'textarea'],
  ['story_forever', 'Chapter 5 — Our next chapter', 'textarea'], ['invitation_message', 'Invitation letter message', 'textarea'],
];
const value = key => Object.hasOwn(props.old, key) ? props.old[key] : props.data.wedding[key];
const show = key => props.data.wedding[key]?.trim() || 'TBD';
const date = key => {
  const v = props.data.wedding[key];
  return v ? new Intl.DateTimeFormat('en-US', { dateStyle: 'long' }).format(new Date(v + 'T00:00:00')) : 'TBD';
};
const time = key => {
  const v = props.data.wedding[key];
  if (!v) return 'TBD';
  const [h, m] = v.split(':').map(Number);
  return (h % 12 || 12) + ':' + String(m).padStart(2, '0') + ' ' + (h >= 12 ? 'PM' : 'AM');
};
</script>

<template>
  <WeddingExperience v-if="guestPage" :wedding="data.wedding" :guest="data.name" :force-open="Boolean(data.confirmed || errors?.length || notice)">
  <section class="wedding-details" aria-label="Wedding details">
    <p class="eyebrow">Everything you need to know</p><h2>Our wedding day</h2>
    <div class="detail-grid">
      <article><h3>Ceremony</h3><p>{{ date("wedding_date") }} · {{ time("ceremony_time") }}</p><p>{{ show("ceremony_venue") }}</p><p>{{ show("ceremony_address") }}</p></article>
      <article><h3>Reception</h3><p>{{ time("reception_time") }}</p><p>{{ show("reception_venue") }}</p><p>{{ show("reception_address") }}</p></article>
      <article><h3>Attire</h3><p>Motif: {{ show("motif") }}</p><p>Dress code: {{ show("dress_code") }}</p></article>
      <article><h3>RSVP &amp; contact</h3><p>Reply by: {{ date("rsvp_deadline") }}</p><p>{{ show("contact_name") }}</p><p>{{ show("contact_phone") }}</p><p>{{ show("contact_email") }}</p></article>
      <article><h3>Wedding program</h3><p>{{ show("schedule") }}</p></article>
      <article><h3>Guest reminders</h3><p>{{ show("guest_notes") }}</p></article>
    </div>
  </section>

    <section class="reply reply--stationery" id="rsvp">
      <p class="eyebrow">Répondez s’il vous plaît</p>
      <template v-if="screen === 'home'">
        <h2>Join us on<br><i>our wedding day.</i></h2>
        <p>We’d love to have you by our side. Scan the QR code on your invitation or open your personal link to confirm your attendance.</p>
      </template>
      <template v-else-if="data.confirmed">
        <div class="confirmation-stamp" aria-hidden="true">CONFIRMED</div><h2>You’re on<br><i>the guest list.</i></h2>
        <p>Your attendance is confirmed. We can’t wait to celebrate with you!</p>
      </template>
      <template v-else>
        <h2>Dear <i>{{ data.name }},</i></h2>
        <p>We’ve saved you a seat. Type CONFIRMED below to let us know you’ll be there.</p>
        <form method="post"><input type="hidden" name="_token" :value="csrf">
          <label>Attendance confirmation<input name="confirmation" placeholder="CONFIRMED" pattern="CONFIRMED" title="Type CONFIRMED in capital letters" autocapitalize="characters" spellcheck="false" :value="old.confirmation" required></label>
          <label>Email address (optional)<input type="email" name="email" autocomplete="email" maxlength="254" :value="old.email"></label>
          <p v-for="error in errors" :key="error" role="alert">{{ error }}</p>
          <button>Confirm my attendance <span>↗</span></button>
        </form>
      </template>
      <p class="signature">With love,<br><i>Jericho &amp; Camille</i></p>
    </section>

  </WeddingExperience>
  <template v-else>
  <header><a href="/" class="brand"><i>J<span>&amp;</span>C</i><span>The Estrellados</span></a><span class="year">Wedding · {{ data.wedding.wedding_date?.slice(0, 4) || "TBD" }}</span></header>
  <main v-if="screen === 'settings'" class="ledger settings">
    <div class="toolbar"><a href="/hosts">← Guest list</a><a href="/">View wedding site</a></div>
    <p class="eyebrow">Host controls</p><h1>Wedding <i>settings</i></h1>
    <p>Empty details appear as TBD on the wedding site. All information and the photo saved here are visible to visitors.</p>
    <p v-if="notice" role="status">{{ notice }}</p>
    <p v-for="error in errors" :key="error" role="alert">{{ error }}</p>
    <form action="/hosts/settings" method="post" enctype="multipart/form-data">
      <input type="hidden" name="_token" :value="csrf">
      <div class="settings-grid">
        <label v-for="[key, label, type] in fields" :key="key" :class="{'full': type === 'textarea'}">{{ label }}
          <textarea v-if="type === 'textarea'" :name="key" :value="value(key)" rows="4" :maxlength="key.startsWith('story_') || key === 'invitation_message' ? 1500 : 3000" placeholder="TBD"></textarea>
          <input v-else :name="key" :type="type || 'text'" :value="value(key)" :placeholder="type ? undefined : 'TBD'" :maxlength="!type || type === 'email' || type === 'tel' ? 254 : undefined">
        </label>
      </div>
      <section class="photo-setting">
        <h2>Wedding photo</h2>
        <img v-if="data.wedding.photo_url" :src="data.wedding.photo_url" alt="Current wedding photo">
        <label>Upload original photo (JPG, PNG or WebP; max 4 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <label v-if="data.wedding.photo_url" class="check"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
      </section>
      <button>Save wedding details</button>
    </form>
    <PhotoSettings :wedding="data.wedding" :csrf="csrf" />
  </main>
  <main v-else-if="screen === 'login'" class="login">
    <p class="eyebrow">The wedding guest book</p><h1>Host <i>sign in</i></h1>
    <form method="post"><input type="hidden" name="_token" :value="csrf">
      <label>Email address<input name="email" type="email" autocomplete="username" required></label>
      <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
      <p v-for="error in errors" :key="error" role="alert">{{ error }}</p><button>Sign in</button>
    </form>
  </main>
  <main v-else class="ledger">
    <div class="toolbar"><p class="eyebrow">Jericho &amp; Camille</p>
      <form action="/hosts/logout" method="post"><input type="hidden" name="_token" :value="csrf"><button class="link">Sign out</button></form>
    </div>
    <h1>The <i>guest list</i></h1>
    <p><a class="settings-link" href="/hosts/settings">Wedding settings →</a></p>
    <form class="new" action="/hosts/guests" method="post"><input type="hidden" name="_token" :value="csrf">
      <label>Guest’s name<input name="invited_name" maxlength="150" required :value="old.invited_name"></label><button>Create invitation</button>
    </form>
    <p v-if="notice" role="status">{{ notice }}</p><p v-for="error in errors" :key="error" role="alert">{{ error }}</p>
    <nav aria-label="Filter guests"><a v-for="item in [['All', '', data.total], ['Pending', 'pending', data.total-data.confirmed], ['Confirmed', 'confirmed', data.confirmed]]" :key="item[0]" :href="item[1] ? '/hosts?status='+item[1] : '/hosts'" :aria-current="(data.filter || '') === item[1] ? 'page' : undefined">{{ item[0] }} ({{ item[2] }})</a></nav>
    <p v-if="data.guests.total"><a :href="data.filter ? '/hosts/guests/print?status='+encodeURIComponent(data.filter) : '/hosts/guests/print'">Print QR cards ({{ data.guests.total }})</a></p>
    <p v-if="!data.guests.data.length">No guests in this list yet.</p>
    <article v-for="guest in data.guests.data" :key="guest.id">
      <div class="row"><div><strong>{{ guest.guestName || guest.name }}</strong><small v-if="guest.guestName && guest.guestName !== guest.name">Invited as {{ guest.name }}</small><small v-if="guest.email">{{ guest.email }}</small></div>
      <span class="badge">{{ guest.confirmed ? 'Confirmed' : 'Pending' }}</span><button class="link" :aria-expanded="opened === guest.id" @click="opened = opened === guest.id ? null : guest.id">Invitation</button></div>
      <div v-if="opened === guest.id" class="qr"><img :src="guest.qr" width="160" height="160" :alt="'RSVP QR code for '+guest.name"><div><a :href="guest.qr" :download="'invitation-'+guest.id+'.png'">Download QR code</a><label>Personal link<input :value="guest.url" readonly @focus="$event.target.select()"></label></div></div>
    </article>
    <nav v-if="data.guests.last_page > 1" aria-label="Pages"><a v-if="data.guests.prev_page_url" :href="data.guests.prev_page_url">Previous</a><span>Page {{ data.guests.current_page }} of {{ data.guests.last_page }}</span><a v-if="data.guests.next_page_url" :href="data.guests.next_page_url">Next</a></nav>
  </main>
  <footer><span>Jericho &amp; Camille</span><a v-if="screen !== 'dashboard' && screen !== 'settings'" href="/hosts">Host sign in</a></footer>
  </template>
</template>

<style scoped>
.invitation--story{display:flex;flex-direction:column;align-items:stretch;gap:1.25rem;padding:1rem 0 2rem}.reply--stationery{position:relative;background:#f8f6f0;border:1px solid #e3ded3;padding:clamp(1.25rem,5vw,3rem);width:min(100%,650px);margin:1rem auto;text-align:center;overflow:hidden}.reply--stationery>p{margin-inline:auto}.reply--stationery form{text-align:left}.reply--stationery form button{width:100%}.confirmation-stamp{display:inline-block;border:2px solid #837967;color:#837967;padding:.35rem .7rem;letter-spacing:.15em;font-size:.85rem;transform:rotate(-7deg);animation:stamp-in .5s ease-out both}.closing-wrap{width:min(1150px,90%);margin:0 auto 2rem}@keyframes stamp-in{from{opacity:0;transform:scale(1.6) rotate(-7deg)}to{opacity:1;transform:scale(1) rotate(-7deg)}}@media(prefers-reduced-motion:reduce){.confirmation-stamp{animation:none}}
</style>
