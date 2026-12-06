import { useEffect, useState } from 'react';
import AddForm from '../components/AddForm';
import EditForm from '../components/EditForm';
import TasksPanel from '../components/TasksPanel';
import CalendarPanel from '../components/CalendarPanel';
import { EntryType } from '../Types';

const CLOSED = 0;
const ADD = 1;
const EDIT = 2;

const AddEditForm = ({ date, entry, onSuccess }: {
  date: string,
  entry: EntryType | null,
  onSuccess: (msg: string, newEntry: EntryType) => void,
}) => {

  const [componentMode, setComponentMode] = useState(CLOSED);

  function editDone(msg: string, newEntry: EntryType) {
    setComponentMode(CLOSED);
    onSuccess(msg, newEntry);
  }

  const appendToContent = (text: string) => {
    const textarea = document.querySelector('textarea[name="content"]') as HTMLTextAreaElement | null;
    if (!textarea) return;

    textarea.value = textarea.value ? `${textarea.value}\n${text}
` : text;
    textarea.setSelectionRange(textarea.value.length, textarea.value.length);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  };

  useEffect(() => {
    setComponentMode(entry ? EDIT : CLOSED);
  }, [entry?.content]);

  return (
    <>
      {componentMode === CLOSED && (
        <button
          type="button"
          className="btn btn-default"
          id="addFormBtn"
          onClick={() => setComponentMode(ADD)}
        >
          Show Add Form
        </button>
      )}
      {componentMode === ADD && (
        <>
          <AddForm date={date} onSuccess={editDone} content="" />
          <TasksPanel date={entry?.date || date} onPickTask={appendToContent} />
          <CalendarPanel date={entry?.date || date} onPickEvent={appendToContent} />
        </>
      )}

      {componentMode === EDIT && entry && (
        <>
          <EditForm entry={entry} onSuccess={(msg: string, newEntry: EntryType) => editDone(msg, newEntry)} />
          <TasksPanel date={entry?.date || date} onPickTask={appendToContent} />
          <CalendarPanel date={entry?.date || date} onPickEvent={appendToContent} />
        </>
      )}


    </>
  );
};

export default AddEditForm;
