import { subDays } from 'date-fns';
import { useTranslation } from '@/Hooks/useTranslation';

const views = {
    dayGridMonth: 'month',
    timeGridWeek: 'week',
    timeGridDay: 'day',
    listWeek: 'list',
};

const dateLocales = { es: 'es-ES', ca: 'ca-ES', 'en-gb': 'en-GB' };
const shortDate = { day: '2-digit', month: '2-digit' };
const fullDate = { ...shortDate, year: 'numeric' };

function rangeTitle({ type, start, end, currentStart }, locale) {
    if (!start || !end) return new Date().toLocaleDateString(locale, fullDate);

    if (type === 'dayGridMonth') {
        // El rango de eventos también incluye días de los meses adyacentes.
        const title = currentStart.toLocaleDateString(locale, { month: 'long', year: 'numeric' });
        return title.charAt(0).toUpperCase() + title.slice(1);
    }
    if (type === 'timeGridDay') return start.toLocaleDateString(locale, fullDate);

    // El fin de FullCalendar es exclusivo. La consulta conserva ese límite.
    const last = subDays(end, 1);
    return `${start.toLocaleDateString(locale, shortDate)} - ${last.toLocaleDateString(locale, fullDate)}`;
}

export default function ScheduleNavigation({ calendarApi, range, calendarLocale, labels }) {
    const __ = useTranslation();
    const { code, buttonHints, buttonText } = calendarLocale;
    const activeLabel = labels[views[range.type]];
    function directionTitle(direction, key) {
        if (code === 'en-gb') return buttonHints[direction].replace('$0', activeLabel);

        const translated = __(key);
        return translated === key ? buttonText[direction] : translated;
    }

    return (
        <div className="card-header d-flex flex-wrap flex-md-nowrap row-gap-2 justify-content-between align-items-center">
            <div className="btn-group" role="group">
                {Object.entries(views).map(([type, label]) => (
                    <button
                        key={type}
                        className={`btn btn-sm ${range.type === type ? 'btn-primary' : 'btn-outline-primary'}`}
                        onClick={() => calendarApi?.changeView(type)}
                    >
                        {labels[label]}
                    </button>
                ))}
            </div>
            <div className="flex-grow-1 text-center">
                <span className="fw-semibold">{rangeTitle(range, dateLocales[code])}</span>
            </div>
            <div className="d-flex gap-1">
                <button className="btn btn-sm btn-outline-secondary" onClick={() => calendarApi?.prev()} title={directionTitle('prev', 'anterior')}>
                    <i className="la la-chevron-left"></i>
                </button>
                <button className="btn btn-sm btn-outline-secondary mx-2" onClick={() => calendarApi?.today()}>
                    {labels.today}
                </button>
                <button className="btn btn-sm btn-outline-secondary" onClick={() => calendarApi?.next()} title={directionTitle('next', 'siguiente')}>
                    <i className="la la-chevron-right"></i>
                </button>
            </div>
        </div>
    );
}
