import type { Client, DataOf } from '@eugene-erg/sync';
import { button, element, written } from './page';
import type { Photos } from './photos';
import type { Server } from './server';

/** Shows the list. `closed` is called when the server does not know the user any more. */
export function showTasks(sync: Client<Server>, photos: Photos, closed: () => void): void {
  const form = element('new', HTMLFormElement);
  const told = element('told', HTMLElement);
  const more = element('more', HTMLButtonElement);
  const tasks = sync.read('tasks', {}, { title: true, isDone: true, photo: true }, { limit: 20 });

  type Task = NonNullable<DataOf<typeof tasks>>[number];

  tasks.subscribe(({ data, status, stale, error, hasMore }) => {
    element('tasks', HTMLElement).replaceChildren(...(data ?? []).map(drawn));
    more.hidden = !hasMore;
    told.textContent = error?.code === 'denied' ? ''
      : status === 'loading' ? 'Loading…'
        : status === 'error' ? `It is not loaded: ${error?.message}`
          : stale ? 'There is no connection. This is what was here the last time; what you do now will be sent later.'
            : data?.length === 0 ? 'Nothing is to be done.' : '';

    if (error?.code === 'denied') {
      closed();
    }
  });

  sync.queue.subscribe(({ waiting, rejected, stopped }) => {
    const { sent, size } = waiting.reduce((sum, { upload }) => ({ sent: sum.sent + (upload?.sent ?? 0), size: sum.size + (upload?.size ?? 0) }), { sent: 0, size: 0 });
    element('sending', HTMLElement).textContent = size === 0 ? '' : `The photos are being sent: ${Math.floor(sent / size * 100)}%`;
    element('refused', HTMLElement).replaceChildren(...rejected.map(({ id, reason }) => {
      const item = document.createElement('li');
      item.append(`The server has refused: ${reason.message} `, button('Clear', () => sync.queue.dismiss(id)));

      return item;
    }));

    if (stopped?.code === 'unauthenticated') {
      closed();
    }
  });

  form.onsubmit = (event) => {
    event.preventDefault();
    const title = written(form, 'title');

    if (title !== '') {
      const [photo] = element('photo', HTMLInputElement).files ?? [];
      // the task is on the screen at once, with its photo; they go when they can
      sync.run('addTask', { id: sync.newId('task'), title, photo: photo === undefined ? null : sync.file(photo) });
      form.reset();
    }
  };
  more.onclick = () => tasks.more();
  element('list', HTMLElement).hidden = false;

  function drawn(task: Task): HTMLElement {
    const item = document.createElement('li');
    const title = document.createElement('span');
    title.textContent = task.title;                       // as text: what others write is not HTML
    item.className = task.isDone ? 'done' : '';
    item.append(title);

    if (task.photo !== null) {
      const image = Object.assign(document.createElement('img'), { alt: '' });
      void photos.address(task.photo).then((address) => { image.src = address ?? ''; image.hidden = address === null; });
      item.prepend(image);
    }

    if (task.$pending) {
      item.append(Object.assign(document.createElement('small'), { textContent: 'not sent yet' }));
    }

    if (!task.isDone) {
      item.append(button('Done', () => sync.run('finishTask', { id: task.$key })));
    }

    return item;
  }
}
