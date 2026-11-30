const MONTHS = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho",
                "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];
const short = (month) => MONTHS[month].slice(0, 3);

const parse = (iso) => new Date(`${iso}T00:00:00`);
const midnight = () => new Date(new Date().toDateString());

/** The days in large type and the month under them: "7–23" over "Ago 2026". */
export function dateParts(event, { long = false } = {}) {
    const from = parse(event.starts_on);
    const to = parse(event.ends_on || event.starts_on);
    const name = long ? (m) => MONTHS[m] : short;

    const days = from.getTime() === to.getTime() ? `${from.getDate()}` : `${from.getDate()}–${to.getDate()}`;
    let month;
    if (from.getFullYear() !== to.getFullYear()) {
        month = `${name(from.getMonth())} ${from.getFullYear()} – ${name(to.getMonth())} ${to.getFullYear()}`;
    } else if (from.getMonth() !== to.getMonth()) {
        month = `${name(from.getMonth())}–${name(to.getMonth())} ${to.getFullYear()}`;
    } else {
        month = `${name(from.getMonth())} ${from.getFullYear()}`;
    }
    return { days, month, year: from.getFullYear() };
}

export function eventState(event) {
    const today = midnight();
    if (parse(event.ends_on || event.starts_on) < today) return "past";
    return parse(event.starts_on) <= today ? "running" : "upcoming";
}

export function stateChip(event) {
    const [tone, label] = {
        past: ["badge-quiet", "Já passou"],
        running: ["bg-success-subtle text-success-emphasis", "A decorrer"],
        upcoming: ["bg-primary-subtle text-primary-emphasis", "Por abrir"],
    }[eventState(event)];

    return `<span class="badge rounded-pill ${tone}">${label}</span>`;
}
