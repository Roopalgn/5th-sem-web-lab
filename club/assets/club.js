$(function () {
  const $about = $('#about');
  const updateCount = () => $('#charCount').text($about.val().length);
  updateCount();
  $about.on('input', updateCount);

  $('#registrationForm').on('submit', function (event) {
    const form = this;
    const checkedClubs = $('input[name="clubs[]"]:checked').length;
    let valid = form.checkValidity();
    if (!checkedClubs) {
      valid = false;
      $('input[name="clubs[]"]').first().closest('.check-row').addClass('needs-club');
    } else {
      $('.check-row').removeClass('needs-club');
    }
    if (!valid) {
      event.preventDefault();
      event.stopPropagation();
      form.classList.add('was-validated');
      const $alert = $('<div class="alert alert-warning form-alert" role="alert">Please complete the required fields and choose at least one club.</div>');
      $('.form-alert').remove();
      $('#registrationForm').prepend($alert.hide().fadeIn(180));
      $('html, body').animate({ scrollTop: $('#registrationForm').offset().top - 20 }, 250);
    }
  });
});
