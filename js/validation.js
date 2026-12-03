document.addEventListener('DOMContentLoaded', () => {
    // 1. Автоматическая маска +7 (999) 123-45-67 для всех полей телефона
    const phoneInputs = document.querySelectorAll('input[name="phone"]');
    phoneInputs.forEach(input => {
        const formatPhone = (val) => {
            let digits = val.replace(/\D/g, '');
            if (!digits) return '';
            if (digits[0] === '8') digits = '7' + digits.slice(1);
            if (digits[0] !== '7') digits = '7' + digits;
            digits = digits.slice(0, 11);

            if (digits.length === 1) return '+7';

            let res = '+7 (' + digits.slice(1, 4);
            if (digits.length > 4) res += ') ' + digits.slice(4, 7);
            if (digits.length > 7) res += '-' + digits.slice(7, 9);
            if (digits.length > 9) res += '-' + digits.slice(9, 11);
            return res;
        };

        if (input.value) input.value = formatPhone(input.value);

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace') {
                const pos = e.target.selectionStart;
                if (pos === e.target.selectionEnd && pos > 0) {
                    const charBefore = e.target.value[pos - 1];
                    if (/\D/.test(charBefore)) {
                        e.preventDefault();
                        const digits = e.target.value.replace(/\D/g, '');
                        e.target.value = formatPhone(digits.slice(0, -1));
                    }
                }
            }
        });

        input.addEventListener('input', (e) => {
            e.target.value = formatPhone(e.target.value);
        });
    });

    // 2. Только цифры в числовых полях
    const numericInputs = document.querySelectorAll('input[type="number"], input[name="speed"], input[name="price"]');
    numericInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/[^\d]/g, '');
        });
    });

    // 3. Запрет цифр в полях имени
    const nameInputs = document.querySelectorAll('input[name="fio"]');
    nameInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/[0-9]/g, '');
        });
    });

    // 4. Только латиница, цифры и спецсимволы почты в полях E-mail
    const emailInputs = document.querySelectorAll('input[type="email"], input[name="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/[^a-zA-Z0-9@._+-]/g, '');
        });
    });

    // 5. Только латиница, цифры, точка, дефис и подчёркивание в полях логина
    const loginInputs = document.querySelectorAll('input[name="login"], input[name="reg_login"]');
    loginInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/[^a-zA-Z0-9_.-]/g, '');
        });
    });
});
