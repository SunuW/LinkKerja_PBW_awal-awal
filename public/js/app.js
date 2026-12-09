// LinkKerja — bantuan tampilan kecil (opsional)
// Dikerjakan oleh: Lathifah Widya Zahra (Frontend)
 
// Validasi ekstensi file di sisi klien sebelum dikirim ke server
// (validasi utama tetap dilakukan Laravel lewat rule "mimes:pdf,jpg,jpeg" pada Controller)
document.querySelectorAll('input[type="file"][accept]').forEach((input) => {
  input.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const ext = file.name.split('.').pop().toLowerCase();
    const diizinkan = this.accept.replace(/\./g, '').split(',');
    if (!diizinkan.includes(ext)) {
      alert('Unggah file dalam bentuk PDF atau JPG.');
      this.value = '';
    }
  });
});

// ---- Pengganti atribut onclick/onsubmit/onchange di HTML ----
// Diperlukan karena Content-Security-Policy melarang JavaScript inline (script-src 'self').
document.addEventListener('submit', (e) => {
  const pesan = e.target.dataset ? e.target.dataset.confirm : null;
  if (pesan && !window.confirm(pesan)) e.preventDefault();
});

function tampilkanSesuaiPilihan(el) {
  const target = document.getElementById(el.dataset.toggleTarget);
  if (target) target.style.display = el.value === el.dataset.toggleValue ? 'block' : 'none';
}

document.addEventListener('change', (e) => {
  const el = e.target;
  if (el.matches('[data-autosubmit]') && el.form) el.form.submit();
  if (el.matches('[data-toggle-target]')) tampilkanSesuaiPilihan(el);
});

document.querySelectorAll('[data-toggle-target]').forEach(tampilkanSesuaiPilihan);
