const sidebar = document.getElementById('sidebar');
const menuBtn = document.getElementById('menuBtn');

// buka/tutup sidebar di layar kecil
menuBtn.addEventListener('click', (e) => {
  e.stopPropagation();
  sidebar.classList.toggle('open');
});

// klik di luar sidebar = tutup
document.addEventListener('click', (e) => {
  if (!sidebar.contains(e.target)) {
    sidebar.classList.remove('open');
  }
});

// Tahan tombol back di halaman utama tiap peran
const halamanUtama = ['/admin/dashboard', '/dasbor', '/dasbor-bidang', '/penasihat/program-kerja', '/program-kerja/bidang-saya'];

if (halamanUtama.includes(location.pathname)) {
  const pasangPenahan = () => {
    if (!history.state?.penahan) history.pushState({ penahan: true }, '');
  };

  pasangPenahan();
  // Chrome/Edge bisa mengabaikan penahan yang dibuat sebelum user berinteraksi
  document.addEventListener('click', () => {
    history.replaceState({ penahan: true }, '');
    history.pushState({ penahan: true }, '');
  }, { once: true });

  window.addEventListener('popstate', () => {
    if (confirm('Anda masih masuk. Keluar dari akun?')) {
      document.querySelector('.logout-top').closest('form').submit();
    } else {
      history.pushState({ penahan: true }, '');
    }
  });
}