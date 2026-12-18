document.addEventListener('DOMContentLoaded', () => {
  initSlider();
  initReviewToggles();
  initRegisterValidation();
  initApplicationValidation();
  initAdminAutoFilter();
});

/* ---------- Слайдер (переключение каждые 3 секунды) ---------- */
function initSlider() {
  const slider = document.querySelector('.slider');
  if (!slider) return;

  const track = slider.querySelector('.slider-track');
  const slides = track ? track.children.length : 0;
  if (slides === 0) return;

  let index = 0;
  const update = () => {
    track.style.transform = `translateX(-${index * 100}%)`;
  };
  const next = () => {
    index = (index + 1) % slides;
    update();
  };
  const prev = () => {
    index = (index - 1 + slides) % slides;
    update();
  };

  const nextBtn = slider.querySelector('.next');
  const prevBtn = slider.querySelector('.prev');
  if (nextBtn) nextBtn.addEventListener('click', next);
  if (prevBtn) prevBtn.addEventListener('click', prev);

  setInterval(next, 3000);
}

/* ---------- Переключение формы отзыва в кабинете ---------- */
function initReviewToggles() {
  document.querySelectorAll('.review-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.target;
      const form = targetId ? document.getElementById(targetId) : btn.nextElementSibling;
      if (form) {
        form.classList.toggle('hidden');
      }
    });
  });
}

/* ---------- Клиентская проверка регистрации перед отправкой на PHP ---------- */
function initRegisterValidation() {
  const form = document.getElementById('register-form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    const errBox = document.getElementById('register-client-error');
    const login = form.elements.login.value.trim();
    const pass = form.elements.password.value;
    const fullName = form.elements.fullName.value.trim();
    const phone = form.elements.phone.value.trim();
    const email = form.elements.email.value.trim();

    let msg = '';
    if (!login || !pass || !fullName || !phone || !email) {
      msg = 'Заполните все обязательные поля.';
    } else if (!/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/.test(login)) {
      msg = 'Логин должен содержать латинские буквы и цифры (не менее 6 символов).';
    } else if (pass.length < 8) {
      msg = 'Пароль должен содержать не менее 8 символов.';
    }

    if (msg) {
      e.preventDefault();
      if (errBox) errBox.textContent = msg;
    }
  });
}

/* ---------- Клиентская проверка заявки перед отправкой на PHP ---------- */
function initApplicationValidation() {
  const form = document.getElementById('application-form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    const errBox = document.getElementById('application-client-error');
    const title = form.elements.title.value.trim();
    const room = form.elements.id_room.value;
    const dateVal = form.elements.date.value.trim();
    const timeVal = form.elements.time.value.trim();
    const payment = form.elements.id_payment.value;

    let msg = '';
    if (!title || !room || !dateVal || !timeVal || !payment) {
      msg = 'Заполните все поля заявки.';
    } else if (!/^\d{2}\.\d{2}\.\d{4}$/.test(dateVal)) {
      msg = 'Введите дату в формате ДД.ММ.ГГГГ.';
    }

    if (msg) {
      e.preventDefault();
      if (errBox) errBox.textContent = msg;
    }
  });
}

/* ---------- Автоотправка фильтров в админке при смене селектов ---------- */
function initAdminAutoFilter() {
  const filterForm = document.getElementById('admin-filter-form');
  if (!filterForm) return;

  ['admin-status', 'admin-sort'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('change', () => filterForm.submit());
    }
  });
}
