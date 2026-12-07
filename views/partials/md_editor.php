<div class="md" data-md>
  <div class="md-bar" role="toolbar" aria-label="Format teks">
    <button type="button" data-md-act="bold" aria-label="Tebal" title="Tebal"><b>B</b></button>
    <button type="button" data-md-act="italic" aria-label="Miring" title="Miring"><i>I</i></button>
    <button type="button" data-md-act="h2" aria-label="Subjudul" title="Subjudul">H2</button>
    <button type="button" data-md-act="ul" aria-label="Daftar berpoin" title="Daftar berpoin"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/></svg></button>
    <button type="button" data-md-act="ol" aria-label="Daftar bernomor" title="Daftar bernomor">1.</button>
    <button type="button" data-md-act="link" aria-label="Sisipkan tautan" title="Sisipkan tautan"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg></button>
    <label class="md-img" title="Sisipkan gambar"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span class="sr">Sisipkan gambar</span><input type="file" accept="image/jpeg,image/png,image/webp" data-md-img></label>
    <span class="md-help">**tebal**, *miring*, ## subjudul, - poin</span>
  </div>
  <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int)($rows ?? 10) ?>" placeholder="<?= e($placeholder ?? '') ?>"><?= e($value) ?></textarea>
</div>
