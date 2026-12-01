// تبليغ عن خطأ في سؤال
(function () {
  var csrf = (document.querySelector('meta[name=csrf]') || {}).content || '';
  var base = document.querySelector('meta[name=base]').content;
  var reasons = ['جواب خاطئ', 'صياغة ملتبسة', 'سؤال مكرر', 'خطأ إملائي', 'غير ذلك'];
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.rep-btn'); if (!b) return;
    var box = b.parentNode;
    if (box.querySelector('.rep-form')) { box.querySelector('.rep-form').remove(); return; }
    var f = document.createElement('div'); f.className = 'rep-form';
    f.innerHTML = '<select>' + reasons.map(function (r) { return '<option>' + r + '</option>'; }).join('') + '</select>' +
      '<textarea rows="2" placeholder="تفاصيل (اختياري): ما الجواب الصحيح في رأيك؟"></textarea>' +
      '<button type="button" class="btn sm">إرسال التبليغ</button> <span class="rep-msg small"></span>';
    box.appendChild(f);
    f.querySelector('button').onclick = function () {
      var fd = new FormData(); fd.append('_token', csrf); fd.append('qid', b.dataset.q);
      fd.append('reason', f.querySelector('select').value); fd.append('note', f.querySelector('textarea').value);
      fetch(base + 'report', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (j) { f.querySelector('.rep-msg').textContent = j.msg; if (j.ok) { f.querySelector('button').remove(); b.disabled = true; } })
        .catch(function () { f.querySelector('.rep-msg').textContent = 'تعذر الإرسال'; });
    };
  });
})();
