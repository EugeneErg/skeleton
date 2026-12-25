import { PendingCommands } from '@eugene-erg/sync';
import { clientOf } from './client';
import { entrance, leave } from './entrance';
import { element } from './page';
import { Photos } from './photos';
import { showSignIn } from './sign-in';
import { showTasks } from './tasks';

const entered = entrance();

if (entered === null) {
  showSignIn();
} else {
  const sync = clientOf(entered);
  const out = element('out', HTMLButtonElement);

  // The session is over: the list and what is not sent stay, until the same user signs in again.
  showTasks(sync, new Photos(sync, entered), () => showSignIn('Sign in again: your session is over.'));

  out.hidden = false;
  out.onclick = async () => {
    try {
      await sync.close({ data: 'forget' });
    } catch (error) {
      if (!(error instanceof PendingCommands)) {
        throw error;
      }

      if (!confirm('Something is not sent yet, and will be lost. Sign out?')) {
        return;
      }

      await sync.close({ data: 'forget', pending: 'discard' });
    }

    await leave(entered);
    location.reload();
  };
}
