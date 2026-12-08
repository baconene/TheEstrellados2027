<script setup>
import { reactive, onBeforeUnmount } from 'vue';
const props = defineProps({ wedding: Object, csrf: String });
const previews = reactive({});
function selectFile(slot, event) {
  if (previews[slot]) URL.revokeObjectURL(previews[slot]);
  const file = event.target.files?.[0];
  previews[slot] = file ? URL.createObjectURL(file) : '';
}
onBeforeUnmount(() => Object.values(previews).filter(Boolean).forEach(url => URL.revokeObjectURL(url)));
</script>
<template>
  <section class="art-settings" aria-labelledby="art-settings-title">
    <p class="eyebrow">Invitation studio</p>
    <h2 id="art-settings-title">Photo &amp; collage library</h2>
    <p>Choose the exact photographs used on the invitation. Each slot is optional and independently saved. Portrait JPG, PNG or WebP works best for the bride and groom story slides. Stock photos are temporary references. All uploaded artwork and captions are publicly visible. Use photos you have permission to publish.</p>
    <div class="art-upload-grid">
      <article v-for="(label, slot) in wedding.photo_slots" :key="slot" class="art-upload">
        <h3>{{ label }}</h3>
        <p v-if="wedding.artwork?.[slot]?.is_sample" class="sample-label">Temporary stock photograph</p>
        <img v-if="previews[slot] || wedding.artwork?.[slot]?.url" :src="previews[slot] || wedding.artwork[slot].url" referrerpolicy="no-referrer" :alt="label + ' preview'">
        <div v-else class="art-empty">No photo uploaded</div>
        <form :action="'/hosts/photos/' + slot" method="post" enctype="multipart/form-data">
          <input type="hidden" name="_token" :value="csrf">
          <label>Choose JPG, PNG or WebP (4 MB max)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required @change="selectFile(slot, $event)"></label>
          <label>Caption / description<input name="caption" maxlength="200" :value="wedding.artwork?.[slot]?.caption || ''" placeholder="Optional"></label>
          <button type="submit">{{ wedding.artwork?.[slot]?.is_sample ? 'Replace sample' : wedding.artwork?.[slot] ? 'Replace photo' : 'Upload photo' }}</button>
        </form>
        <form v-if="wedding.artwork?.[slot]" :action="'/hosts/photos/' + slot" method="post">
          <input type="hidden" name="_token" :value="csrf">
          <input type="hidden" name="remove" value="1">
          <button class="link" type="submit">Remove photo</button>
        </form>
      </article>
    </div>
  </section>
</template>
<style scoped>
.sample-label{font-size:.75rem;color:#75695d;margin:.2rem 0 .6rem}.art-settings{border-top:1px solid var(--line);padding:2rem 0}.art-settings h2{font-size:2.4rem}.art-upload-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:1rem}.art-upload{border:1px solid var(--line);padding:1rem;min-width:0}.art-upload h3{font:1.2rem var(--serif);margin:0 0 .8rem}.art-upload img,.art-empty{display:grid;place-items:center;width:100%;height:180px;object-fit:contain;background:#f4f1eb;color:#777;font-size:.8rem}.art-upload input[type=file]{padding:.4rem;max-width:100%}.art-upload button{width:100%}.art-upload .link{margin-top:.4rem}
</style>
