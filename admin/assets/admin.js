(function () {
  var list = document.querySelector('[data-list]');
  var tpl = document.getElementById('row-tpl');

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (t.matches('[data-add]') && tpl && list) {
      var id = 'n' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5);
      var wrap = document.createElement('div');
      wrap.innerHTML = tpl.innerHTML.split('__i__').join(id);
      var row = wrap.firstElementChild;
      list.appendChild(row);
      initCounters(row);
      row.scrollIntoView({ behavior: 'smooth', block: 'center' });
      var inp = row.querySelector('input[type=text]');
      if (inp) inp.focus();
    }
    var act = t.getAttribute && t.getAttribute('data-act');
    if (act) {
      var row = t.closest('[data-row]');
      if (act === 'del' && confirm('این مورد حذف شود؟ (با ذخیره‌ی فرم نهایی می‌شود)')) row.remove();
      if (act === 'up' && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
      if (act === 'down' && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
    }
  });

  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute('data-confirm');
    if (m && !confirm(m)) e.preventDefault();
  });

  // پیش‌نمایش تصویر انتخاب‌شده
  document.addEventListener('change', function (e) {
    var f = e.target;
    if (f.type === 'file' && f.files && f.files[0]) {
      var box = f.closest('.img-row');
      var img = box.querySelector('.thumb');
      if (!img) { img = document.createElement('img'); img.className = 'thumb'; box.insertBefore(img, box.firstChild); }
      img.src = URL.createObjectURL(f.files[0]);
    }
  });

  // شمارنده‌ی نویسه برای فیلدهای دارای محدوده (SEO)
  function initCounters(root) {
    (root || document).querySelectorAll('[data-min][data-max]').forEach(function (el) {
      if (el.dataset.ctr) return;
      el.dataset.ctr = 1;
      var s = document.createElement('span');
      s.className = 'ctr';
      el.parentNode.appendChild(s);
      function upd() {
        var n = el.value.length, min = +el.dataset.min, max = +el.dataset.max;
        s.textContent = n + ' / ' + min + '–' + max;
        s.className = 'ctr ' + (n === 0 ? '' : n >= min && n <= max ? 'good' : 'bad');
      }
      el.addEventListener('input', upd);
      upd();
    });
  }
  initCounters();
})();
