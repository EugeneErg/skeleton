import type { DataOf } from '@eugene-erg/sync';
import { sync } from './client';

const page = {
  form: element('new', HTMLFormElement),
  told: element('told', HTMLElement),
  refused: element('refused', HTMLElement),
  tasks: element('tasks', HTMLElement),
  more: element('more', HTMLButtonElement),
};

const tasks = sync.read('tasks', {}, { title: true, isDone: true }, { limit: 20 });

type Task = NonNullable<DataOf<typeof tasks>>[number];

tasks.subscribe(({ data, status, stale, error, hasMore }) => {
  page.tasks.replaceChildren(...(data ?? []).map(drawn));
  page.more.hidden = !hasMore;
  page.told.textContent = status === 'loading' ? 'Loading…'
    : status === 'error' ? `It is not loaded: ${error?.message}`
      : stale ? 'There is no connection. This is what was here the last time; what you do now will be sent later.'
        : data?.length === 0 ? 'Nothing is to be done.' : '';
});

sync.queue.subscribe(({ rejected }) => {
  page.refused.replaceChildren(...rejected.map(({ id, reason }) => {
    const item = document.createElement('li');
    item.append(`The server has refused: ${reason.message} `, button('Clear', () => sync.queue.dismiss(id)));

    return item;
  }));
});

page.form.addEventListener('submit', (event) => {
  event.preventDefault();
  const title = String(new FormData(page.form).get('title')).trim();

  if (title !== '') {
    sync.run('addTask', { id: sync.newId('task'), title });
    page.form.reset();
  }
});

page.more.addEventListener('click', () => tasks.more());

function drawn(task: Task): HTMLElement {
  const item = document.createElement('li');
  const title = document.createElement('span');
  title.textContent = task.title;                         // as text: what others write is not HTML
  item.className = task.isDone ? 'done' : '';
  item.append(title);

  if (task.$pending) {
    item.append(Object.assign(document.createElement('small'), { textContent: 'not sent yet' }));
  }

  if (!task.isDone) {
    item.append(button('Done', () => sync.run('finishTask', { id: task.$key })));
  }

  return item;
}

function button(text: string, press: () => unknown): HTMLElement {
  const made = Object.assign(document.createElement('button'), { type: 'button', textContent: text });
  made.addEventListener('click', press);

  return made;
}

function element<T extends HTMLElement>(id: string, type: abstract new () => T): T {
  const found = document.getElementById(id);

  if (!(found instanceof type)) {
    throw new Error(`There is no #${id} in index.html.`);
  }

  return found;
}
