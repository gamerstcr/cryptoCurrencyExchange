
document.addEventListener('DOMContentLoaded', () => {

	// === 1. Переключение типа пароля и иконки глазика ===
	document.querySelectorAll('.auth__cell').forEach(cell => {
		const input = cell.querySelector('input');
		const eye = cell.querySelector('.eye');

		if (input && eye) {
			eye.addEventListener('click', () => {
				input.type = input.type === 'password' ? 'text' : 'password';
				eye.classList.toggle('off', input.type === 'text');
			});
		}
	});

	// === 2. Оценка надежности пароля ===
	const passwordInput = document.querySelector('input[name="password"]');
	const repeatInput = document.querySelector('input[name="repeat-password"]');
	const progressItems = document.querySelectorAll('.assessment__progress i');
	const progressName = document.querySelector('.progress__name');
	const checkbox = document.querySelector('.form-checkbox');
	const submitBtn = document.querySelector('.action');

	const strengthLabels = ['Very Weak', 'Weak', 'Medium', 'Strong', 'Very Strong'];
	const strengthColors = ['#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#3498db'];

	function getPasswordStrength(password) {
		let strength = 0;
		if (password.length >= 6) strength++;
		if (password.length >= 10) strength++;
		if (/[A-Z]/.test(password)) strength++;
		if (/[0-9]/.test(password)) strength++;
		if (/[^A-Za-z0-9]/.test(password)) strength++;
		return Math.min(strength, 5);
	}

	function updateStrengthIndicator() {
		const val = passwordInput.value;
		const strength = getPasswordStrength(val);
		
		progressItems.forEach((item, index) => {
			if (index < strength) {
				item.style.backgroundColor = strengthColors[strength - 1];
			} else {
				item.style.backgroundColor = '#383A45'; // базовый цвет
			}
		});

		progressName.textContent = val.length > 0 ? strengthLabels[strength - 1] : '';
		progressName.style.color = val.length > 0 ? strengthColors[strength - 1] : '';
	}

	passwordInput.addEventListener('input', updateStrengthIndicator);

	// === 3. Разрешение кнопки сабмита только при валидной форме ===
	function validateForm() {
		const password = passwordInput.value;
		const repeat = repeatInput.value;
		const checked = checkbox.checked;

		submitBtn.disabled = !(password.length >= 6 && password === repeat && checked);
	}

	passwordInput.addEventListener('input', validateForm);
	repeatInput.addEventListener('input', validateForm);
	checkbox.addEventListener('change', validateForm);

	updateStrengthIndicator();
	validateForm();
});
 