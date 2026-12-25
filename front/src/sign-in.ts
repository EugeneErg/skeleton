import { enter, sendCode } from './entrance';
import { element, written } from './page';

/** Shows the two forms: for the address, and then for the code. */
export function showSignIn(why = ''): void {
  const section = element('sign-in', HTMLElement);

  if (!section.hidden) {
    return;                                               // a code may have been sent already
  }

  const address = element('address', HTMLFormElement);
  const code = element('code', HTMLFormElement);
  const wrong = element('wrong', HTMLElement);
  let sent = '';

  on(address, async () => {
    sent = await sendCode(written(address, 'email'));
    code.hidden = false;
    element('digits', HTMLInputElement).focus();
  });
  on(code, async () => {
    await enter(sent, written(code, 'code'));
    location.reload();
  });
  wrong.textContent = why;
  section.hidden = false;

  function on(form: HTMLFormElement, work: () => Promise<void>): void {
    form.onsubmit = async (event) => {
      event.preventDefault();
      wrong.textContent = '';
      await work().catch((error: unknown) => { wrong.textContent = error instanceof Error ? error.message : String(error); });
    };
  }
}
