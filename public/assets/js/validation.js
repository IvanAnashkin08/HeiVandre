export function validateName(name) {
    if (typeof name !== 'string' || name.trim().length < 2) {
        return 'Имя должно содержать минимум 2 символа';
    }
    return null;
}

export function validatePhone(phone, required = true) {
    if (!phone || !phone.trim()) {
        return required ? 'Введите телефон' : null;
    }
    const trimmed = phone.trim();
    const digits = trimmed.replace(/\D/g, '');
    if (!/^[0-9+\-\s()]+$/.test(trimmed) || digits.length < 10 || digits.length > 15) {
        return 'Телефон должен содержать 10–15 цифр и только допустимые символы';
    }
    return null;
}

export function validateEmail(email) {
    if (typeof email !== 'string' || !/^\S+@\S+\.\S+$/.test(email.trim())) {
        return 'Некорректный email';
    }
    return null;
}

export function validatePassword(password) {
    if (typeof password !== 'string' || password.length < 6) {
        return 'Пароль должен быть не короче 6 символов';
    }
    return null;
}

export function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escapeXml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
}

export function placeholderImage(title) {
    const raw = String(title || 'Товар').trim();
    let line1 = raw;
    let line2 = '';


    if (raw.length > 22) {
        const mid = raw.lastIndexOf(' ', 22);
        const cut = mid > 8 ? mid : 22;
        line1 = raw.slice(0, cut);
        line2 = raw.slice(cut).trim();
    }

    const t1 = escapeXml(line1);
    const t2 = escapeXml(line2);

    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">
        <rect width="600" height="400" fill="#E8D5C4"/>
        <text x="300" y="${line2 ? '190' : '205'}" text-anchor="middle" fill="#8C583A" font-family="Segoe UI, Arial, sans-serif" font-size="26" font-weight="600">${t1}</text>
        ${line2 ? `<text x="300" y="230" text-anchor="middle" fill="#8C583A" font-family="Segoe UI, Arial, sans-serif" font-size="26" font-weight="600">${t2}</text>` : ''}
    </svg>`;

    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
}