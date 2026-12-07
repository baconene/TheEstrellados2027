<script setup>
import { ref } from 'vue';

defineProps({ screen: String, data: Object, csrf: String, errors: Array, old: Object, notice: String });
const opened = ref(null);
</script>

<template>
  <header><a href="/" class="brand"><i>J<span>&amp;</span>C</i><span>The Estrellados</span></a><span class="year">Wedding · 2027</span></header>
  <main v-if="screen === 'home' || screen === 'invitation'" class="invitation">
    <section class="paper" aria-labelledby="names">
      <div class="botanical" aria-hidden="true"><span v-for="i in 3" :key="i" class="stem"><b></b><em></em></span></div>
      <div class="paper-copy">
        <p class="eyebrow">The wedding of</p>
        <h1 id="names">Jericho<br><i>&amp; Camille</i></h1>
        <div class="rule">✧</div>
        <p class="date">January 16, 2027</p><p class="small">Tentative date</p>
      </div>
    </section>
    <section class="reply">
      <p class="eyebrow">Répondez s’il vous plaît</p>
      <template v-if="screen === 'home'">
        <h2>Join us on<br><i>our wedding day.</i></h2>
        <p>We’d love to have you by our side. Scan the QR code on your invitation or open your personal link to confirm your attendance.</p>
      </template>
      <template v-else-if="data.confirmed">
        <h2>You’re on<br><i>the guest list.</i></h2>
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
  <footer><span>Jericho &amp; Camille</span><a v-if="screen !== 'dashboard'" href="/hosts">Host sign in</a></footer>
</template>
