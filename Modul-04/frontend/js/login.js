// ===== Halaman login (login.html) =====

$('#login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const button = e.target.querySelector('[type=submit]');
  button.disabled = true;
  button.textContent = 'Memproses...';
  $('#field-errors').textContent = '';
  try {
    const result = await apiFetch('/login', {
      method: 'POST',
      auth: false,
      body: JSON.stringify(Object.fromEntries(new FormData(e.target))),
    });
    localStorage.setItem(tokenKey, result.token);
    localStorage.setItem(roleKey, result.user.role);
    localStorage.setItem(userKey, result.user.name);
    goTo('index.html', `Login berhasil sebagai ${result.user.role}.`);
  } catch (err) {
    if (err.status === 422) showErrors(err.errors);
    else showNotice(err.message, true);
    button.disabled = false;
    button.textContent = 'Login';
  }
});
