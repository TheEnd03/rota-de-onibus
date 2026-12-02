'use strict';

const alertRegion = document.querySelector('#trip-alerts');
const enableButton = document.querySelector('#enable-trip-notifications');
const permissionStatus = document.querySelector('#trip-notification-status');
const canNotify = 'Notification' in window && 'serviceWorker' in navigator && window.isSecureContext;
const sent = new Set();
const clock = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Fortaleza', year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
});

let settings;

function localClock(now) {
    const parts = Object.fromEntries(clock.formatToParts(now).map(part => [part.type, part.value]));
    return Date.UTC(+parts.year, +parts.month - 1, +parts.day, +parts.hour, +parts.minute, +parts.second);
}

function upcomingAlert(reminder, localTime) {
    const [hour, minute] = reminder.departure.split(':').map(Number);
    const currentDay = new Date(localTime);
    currentDay.setUTCHours(0, 0, 0, 0);
    // A reminder before midnight may refer to the following morning's trip.
    for (const dayOffset of [0, 1]) {
        const date = new Date(currentDay);
        date.setUTCDate(date.getUTCDate() + dayOffset);
        if (date.getUTCDay() === 0 || date.getUTCDay() === 6) continue;
        const departure = date.setUTCHours(hour, minute, 0, 0);
        const due = departure - reminder.minutes_before * 60000;
        if (localTime >= due && localTime < due + 60000) return departure;
    }
    return null;
}

async function showAlert(reminder, tag) {
    const direction = reminder.direction === 'outbound' ? 'Ida para a escola' : 'Volta da escola';
    const message = `${reminder.line_name} · saída às ${reminder.departure} (horário de São Luís).`;
    const notice = document.createElement('div');
    notice.className = 'notice';
    const title = document.createElement('strong');
    title.textContent = direction;
    const body = document.createElement('p');
    body.textContent = message;
    const dismiss = document.createElement('button');
    dismiss.className = 'secondary';
    dismiss.type = 'button';
    dismiss.textContent = 'Dispensar';
    dismiss.addEventListener('click', () => notice.remove());
    notice.append(title, body, dismiss);
    alertRegion.append(notice);

    if (canNotify && Notification.permission === 'granted') {
        try {
            const worker = await navigator.serviceWorker.getRegistration();
            if (worker?.active) await worker.showNotification(direction, {body: message, tag, icon: '/icon-192.png'});
        } catch {
            // The in-app reminder has already been shown.
        }
    }
}

function checkReminders() {
    if (!settings) return;
    const now = localClock(new Date());
    for (const reminder of settings.reminders) {
        const departure = upcomingAlert(reminder, now);
        if (departure === null) continue;
        const tag = `rota-alert-v1:${settings.account}:${reminder.direction}`;
        const occurrence = String(departure);
        if (sent.has(tag + occurrence)) continue;
        try {
            if (localStorage.getItem(tag) === occurrence) continue;
            localStorage.setItem(tag, occurrence);
        } catch {
            // The page can still deduplicate when browser storage is blocked.
        }
        sent.add(tag + occurrence);
        void showAlert(reminder, tag);
    }
}

async function refreshReminders() {
    try {
        const response = await fetch('/lembretes/dados', {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (response.ok) settings = await response.json();
        else if ([401, 403].includes(response.status)) settings = null;
        checkReminders();
    } catch {
        // Last loaded settings still work while the page remains open.
    }
}

if (enableButton && canNotify && Notification.permission !== 'denied') {
    enableButton.hidden = Notification.permission === 'granted';
    if (enableButton.hidden) permissionStatus.textContent = 'Notificações autorizadas no aparelho.';
    enableButton.addEventListener('click', async () => {
        try {
            const result = await Notification.requestPermission();
            enableButton.hidden = result !== 'default';
            permissionStatus.textContent = result === 'granted'
                ? 'Notificações autorizadas no aparelho.'
                : 'Os lembretes serão exibidos dentro do app.';
        } catch {
            permissionStatus.textContent = 'Os lembretes serão exibidos dentro do app.';
        }
    });
}

void refreshReminders();
window.setInterval(checkReminders, 5000);
window.setInterval(refreshReminders, 60000);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) void refreshReminders();
});

const stopNotification = document.querySelector('#enable-stop-notifications');
if (stopNotification && canNotify) {
    const status = document.querySelector('#stop-notification-status');
    const tag = 'rota-stop-v1:' + stopNotification.dataset.stop;
    async function notifyStop() {
        try {
            if (sessionStorage.getItem(tag)) return;
            const registration = await navigator.serviceWorker.ready;
            await registration.showNotification('Atenção no ponto de espera (simulação)', {
                body: stopNotification.dataset.name, tag, icon: '/icon-192.png',
            });
            sessionStorage.setItem(tag, 'sent');
        } catch {
            // The stop page still presents the alert.
        }
    }
    if (Notification.permission === 'granted') void notifyStop();
    if (Notification.permission === 'default') {
        stopNotification.hidden = false;
        stopNotification.addEventListener('click', async () => {
            try {
                const permission = await Notification.requestPermission();
                stopNotification.hidden = permission !== 'default';
                if (permission === 'granted') await notifyStop();
                else status.textContent = 'O aviso continua disponível nesta tela.';
            } catch {
                status.textContent = 'O aviso continua disponível nesta tela.';
            }
        });
    }
}
