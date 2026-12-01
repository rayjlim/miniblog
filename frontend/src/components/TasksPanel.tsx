import { useState } from 'react';
import { REST_ENDPOINT } from '../constants';
import createHeaders from '../utils/createHeaders';

interface TaskItem {
  title: string;
  due: string;
}

interface TasksPanelProps {
  date: string;
  onPickTask: (title: string) => void;
}

const TasksPanel = ({ date, onPickTask }: TasksPanelProps) => {
  const [tasks, setTasks] = useState<TaskItem[]>([]);
  const [totalItems, setTotalItems] = useState(0);
  const [isLoadingTasks, setIsLoadingTasks] = useState(false);

  const fetchTasks = async () => {
    setIsLoadingTasks(true);
    try {
      const query = new URLSearchParams({ date });
      const response = await fetch(`${REST_ENDPOINT}/tasks/?${query}`, {
        headers: createHeaders(),
      });
      const data = await response.json();
      setTasks(data.tasks || []);
      setTotalItems(data.totalItems ?? 0);
    } finally {
      setIsLoadingTasks(false);
    }
  };

  return (
    <div className="tasks-panel">
      <button
        type="button"
        className="btn btn-secondary"
        onClick={fetchTasks}
        disabled={isLoadingTasks}
      >
        <i className="fa fa-tasks" />{' '}
        {isLoadingTasks ? 'Loading...' : 'Get Tasks'}
      </button>
      {tasks.length > 0 && (
        <div className="tasks-result">
          <p className="small">{`${totalItems} tasks`}</p>
          <ul>
            {tasks.map((task, index) => (
              <li key={`${task.title}-${index}`}>
                <button
                  type="button"
                  className="btn btn-sm btn-secondary"
                  onClick={() => onPickTask(task.title)}
                >
                  <i className="fa fa-plus" />
                </button>
                {` ${task.title}`}
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
};

export default TasksPanel;
