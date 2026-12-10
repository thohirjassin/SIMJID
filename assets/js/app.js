// ============================================
// SISTEM INFORMASI MASJID - MAIN JS
// ============================================

$(document).ready(function () {

  // ---- Sidebar Toggle ----
  $('#toggleSidebar').on('click', function () {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('open');
    document.querySelector('.main-wrapper').classList.toggle('expanded');
  });

  // ---- Clock ----
  function updateClock() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    const ss = String(now.getSeconds()).padStart(2, '0');
    const el = document.getElementById('currentTime');
    if (el) el.textContent = `${hh}:${mm}:${ss}`;
  }
  setInterval(updateClock, 1000);
  updateClock();

  // ---- Hijri Date ----
  function getHijriDate() {
    try {
      const formatter = new Intl.DateTimeFormat('id-TN-u-ca-islamic', {
        day: 'numeric', month: 'long', year: 'numeric'
      });
      const hijri = formatter.format(new Date());
      const el = document.querySelector('#hijriDate span');
      if (el) el.textContent = hijri;
    } catch (e) {
      const el = document.querySelector('#hijriDate span');
      if (el) el.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }
  }
  getHijriDate();

  // ---- Auto-dismiss flash ----
  setTimeout(function () {
    const flash = document.getElementById('flashMsg');
    if (flash) flash.style.opacity = '0', setTimeout(() => flash.remove(), 400);
  }, 4000);

  // ---- Tabs ----
  $(document).on('click', '.tab-btn', function () {
    const target = $(this).data('tab');
    const container = $(this).closest('.tabs-wrapper');
    container.find('.tab-btn').removeClass('active');
    container.find('.tab-content').removeClass('active');
    $(this).addClass('active');
    container.find(`#${target}`).addClass('active');
  });

  // ---- Modal ----
  window.openModal = function (id) {
    const m = document.getElementById(id);
    if (m) m.classList.add('open');
  };
  window.closeModal = function (id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('open');
  };

  $(document).on('click', '.modal-overlay', function (e) {
    if (e.target === this) this.classList.remove('open');
  });

  $(document).on('click', '[data-modal]', function () {
    openModal($(this).data('modal'));
  });

  $(document).on('click', '[data-close-modal]', function () {
    closeModal($(this).data('close-modal'));
  });

  // ---- DataTables default ----
  if ($.fn.DataTable) {
    // Hapus baris placeholder ber-colspan ("Tidak ada data") agar jumlah kolom cocok;
    // DataTables akan menampilkan pesan kosong sendiri.
    $('.datatable tbody tr').has('td[colspan]').remove();
    $('.datatable').DataTable({
      language: {
        url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
      },
      responsive: true,
      pageLength: 25,
      dom: '<"top"lf>rt<"bottom"ip>',
    });
  }

  // ---- Confirm Delete ----
  $(document).on('click', '.btn-delete', function (e) {
    if (!confirm('Yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.')) {
      e.preventDefault();
    }
  });

  // ---- AJAX Form Submit ----
  $(document).on('submit', '.ajax-form', function (e) {
    e.preventDefault();
    const form = $(this);
    const btn = form.find('[type=submit]');
    const originalText = btn.html();
    btn.html('<span class="spinner"></span> Menyimpan...').prop('disabled', true);

    $.ajax({
      url: form.attr('action'),
      method: form.attr('method') || 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false,
      success: function (res) {
        try {
          const data = typeof res === 'string' ? JSON.parse(res) : res;
          if (data.success) {
            showToast(data.message || 'Data berhasil disimpan', 'success');
            if (data.reload) setTimeout(() => location.reload(), 800);
            if (data.closeModal) closeModal(data.closeModal);
          } else {
            showToast(data.message || 'Terjadi kesalahan', 'error');
          }
        } catch (err) {
          location.reload();
        }
      },
      error: function () {
        showToast('Terjadi kesalahan pada server', 'error');
      },
      complete: function () {
        btn.html(originalText).prop('disabled', false);
      }
    });
  });

  // ---- Toast Notification ----
  window.showToast = function (message, type = 'info') {
    const colors = {
      success: { bg: '#d1fae5', color: '#065f46', icon: 'check-circle' },
      error:   { bg: '#fee2e2', color: '#991b1b', icon: 'exclamation-circle' },
      info:    { bg: '#dbeafe', color: '#1e40af', icon: 'info-circle' },
      warning: { bg: '#fef3c7', color: '#92400e', icon: 'exclamation-triangle' },
    };
    const c = colors[type] || colors.info;
    const toast = document.createElement('div');
    toast.style.cssText = `
      position: fixed; bottom: 24px; right: 24px; z-index: 9999;
      background: ${c.bg}; color: ${c.color};
      padding: 14px 20px; border-radius: 10px;
      box-shadow: 0 8px 32px rgba(0,0,0,0.12);
      display: flex; align-items: center; gap: 10px;
      font-size: 13.5px; font-weight: 500; max-width: 360px;
      animation: toastIn 0.3s ease;
    `;
    toast.innerHTML = `<i class="fas fa-${c.icon}"></i> ${message}`;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(10px)'; setTimeout(() => toast.remove(), 300); }, 3500);
  };

  // ---- Number formatting ----
  window.formatRupiah = function (num) {
    return 'Rp ' + parseInt(num || 0).toLocaleString('id-ID');
  };

  // ---- Print ----
  window.printPage = function (el) {
    const content = document.getElementById(el);
    const w = window.open('', '_blank');
    w.document.write('<html><head><title>Print</title>');
    w.document.write('<link rel="stylesheet" href="' + window.location.origin + '/masjid/assets/css/style.css">');
    w.document.write('</head><body>' + content.innerHTML + '</body></html>');
    w.document.close();
    w.print();
  };

  // ---- Charts helper ----
  window.createChart = function (id, type, labels, datasets, options = {}) {
    const ctx = document.getElementById(id);
    if (!ctx) return;
    return new Chart(ctx, {
      type,
      data: { labels, datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        ...options
      }
    });
  };
});
