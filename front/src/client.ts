import { createClient, indexedDb } from '@eugene-erg/sync';
import schema from '../../sync.schema.json';
import type { Server } from './server';

export const sync = createClient<Server>({
  schema,
  // Everybody is one user here. With signing in: the id of the user, and headers with his token.
  storage: indexedDb({ account: 'everybody' }),
  // What the page shows before the server has answered, and without a connection.
  effects: {
    addTask: (draft, { id, title }) => {
      draft.create('task', id, { title, isDone: false });
      draft.read('tasks').append(id);
    },
    finishTask: (draft, { id }) => draft.update('task', id, { isDone: true }),
  },
});
