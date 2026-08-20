document.addEventListener('DOMContentLoaded', function () {

  document.querySelectorAll('.kiin-password-wrapper').forEach(function(wrapper) {

    const input  = wrapper.querySelector('.kiin-password-input');
    const button = wrapper.querySelector('.kiin-password-toggle');

    if (!input || !button) return;

    button.addEventListener('click', function () {

      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      button.textContent = isPassword ? '🙈' : '👁';

    });

  });

});