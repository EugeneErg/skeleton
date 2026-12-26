import { type Client, createClient, indexedDb } from '@eugene-erg/sync';
import { centrifugo } from '@eugene-erg/sync/centrifugo';
import { Centrifuge } from 'centrifuge';
import schema from '../../sync.schema.json';
import type { Entrance } from './entrance';
import type { Server } from './server';

export function clientOf({ user, token }: Entrance): Client<Server> {
  return createClient<Server>({
    schema,
    headers: () => ({ Authorization: `Bearer ${token}` }),
    storage: indexedDb({ account: user }),          // everyone has his own
    // The server tells at once that something has changed. Without this the page asks every minute.
    channel: centrifugo(() => new Centrifuge(new URL('/connection/websocket', location.href.replace(/^http/, 'ws')).href)),
    // What the page shows before the server has answered, and without a connection.
    effects: {
      addTask: (draft, { id, title, photo = null }) => {
        draft.create('task', id, { title, isDone: false, photo });
        draft.read('tasks').append(id);
      },
      finishTask: (draft, { id }) => draft.update('task', id, { isDone: true }),
    },
  });
}
