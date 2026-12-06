import { useState } from 'react';
import { REST_ENDPOINT } from '../constants';
import createHeaders from '../utils/createHeaders';

interface CalendarEvent {
  id: string;
  summary: string;
  location: string | null;
  start: string | null;
  end: string | null;
  allDay: boolean;
}

interface CalendarPanelProps {
  date: string;
  onPickEvent: (summary: string) => void;
}

const formatTime = (event: CalendarEvent) => {
  if (event.allDay || !event.start) {
    return 'All day';
  }
  const start = new Date(event.start);
  const end = event.end ? new Date(event.end) : null;
  const time = start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  return end
    ? `${time} - ${end.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
    : time;
};

const CalendarPanel = ({ date, onPickEvent }: CalendarPanelProps) => {
  const [events, setEvents] = useState<CalendarEvent[]>([]);
  const [totalItems, setTotalItems] = useState(0);
  const [isLoadingEvents, setIsLoadingEvents] = useState(false);

  const fetchEvents = async () => {
    setIsLoadingEvents(true);
    try {
      const query = new URLSearchParams({ date });
      const response = await fetch(`${REST_ENDPOINT}/calendar/?${query}`, {
        headers: createHeaders(),
      });
      const data = await response.json();
      setEvents(data.events || []);
      setTotalItems(data.totalItems ?? 0);
    } finally {
      setIsLoadingEvents(false);
    }
  };

  return (
    <div className="calendar-panel">
      <button
        type="button"
        className="btn btn-secondary"
        onClick={fetchEvents}
        disabled={isLoadingEvents}
      >
        <i className="fa fa-calendar" />{' '}
        {isLoadingEvents ? 'Loading...' : 'Get Events'}
      </button>
      {events.length > 0 && (
        <div className="calendar-result">
          <p className="small">{`${totalItems} events`}</p>
          <ul>
            {events.map((event, index) => (
              <li key={`${event.id}-${index}`}>
                <button
                  type="button"
                  className="btn btn-sm btn-secondary"
                  onClick={() => onPickEvent(event.summary)}
                >
                  <i className="fa fa-plus" />
                </button>
                {` ${event.summary} (${formatTime(event)})`}
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
};

export default CalendarPanel;
