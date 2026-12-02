const MONTHS = ["Jan", "Fev", "Mar", "Abr", "Mai", "Jun", "Jul", "Ago", "Set", "Out", "Nov", "Dez"];

const parse = (iso) => new Date(`${iso}T00:00:00`);
const midnight = () => new Date(new Date().toDateString());

/** The days in large type and the month under them: "7–23" over "Ago 2026". */
export function dateParts(event) {
    const from = parse(event.starts_on);
    const to = parse(event.ends_on || event.starts_on);

    const days = from.getTime() === to.getTime() ? `${from.getDate()}` : `${from.getDate()}–${to.getDate()}`;
    let month;
    if (from.getFullYear() !== to.getFullYear()) {
        month = `${MONTHS[from.getMonth()]} ${from.getFullYear()} – ${MONTHS[to.getMonth()]} ${to.getFullYear()}`;
    } else if (from.getMonth() !== to.getMonth()) {
        month = `${MONTHS[from.getMonth()]}–${MONTHS[to.getMonth()]} ${to.getFullYear()}`;
    } else {
        month = `${MONTHS[from.getMonth()]} ${from.getFullYear()}`;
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
