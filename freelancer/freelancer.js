// TRIVEX - Freelancer module scripts

// Ask before delete/remove buttons (buttons with data-confirm="...")
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-confirm]');
  if (el && !window.confirm(el.getAttribute('data-confirm'))) {
    e.preventDefault();
  }
});

// Show a preview of a newly chosen profile picture
document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
  input.addEventListener('change', function () {
    var img = document.getElementById(input.getAttribute('data-preview'));
    var file = input.files && input.files[0];
    if (!img || !file) return;
    img.src = URL.createObjectURL(file);
    img.classList.remove('hidden');
    var placeholder = document.getElementById('picture-placeholder');
    if (placeholder) placeholder.style.display = 'none';
  });
});

// Character counters under textareas with maxlength
document.querySelectorAll('.counter[data-for]').forEach(function (counter) {
  var field = document.getElementById(counter.getAttribute('data-for'));
  if (!field) return;
  var max = field.getAttribute('maxlength');
  var update = function () { counter.textContent = field.value.length + ' / ' + max; };
  field.addEventListener('input', update);
  update();
});

// Filter a <select> list by typing in a search box
document.querySelectorAll('[data-filter-select]').forEach(function (search) {
  var select = document.getElementById(search.getAttribute('data-filter-select'));
  if (!select) return;
  search.addEventListener('input', function () {
    var term = search.value.toLowerCase();
    Array.prototype.forEach.call(select.options, function (opt) {
      opt.hidden = term !== '' && opt.text.toLowerCase().indexOf(term) === -1;
    });
  });
});

// Mobile: open/close the sidebar
var toggle = document.querySelector('.menu-toggle');
if (toggle) {
  toggle.addEventListener('click', function () {
    document.body.classList.toggle('sidebar-open');
  });
}
