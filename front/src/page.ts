/** An element of index.html. */
export function element<T extends HTMLElement>(id: string, type: abstract new () => T): T {
  const found = document.getElementById(id);

  if (!(found instanceof type)) {
    throw new Error(`There is no #${id} in index.html.`);
  }

  return found;
}

export function button(text: string, press: () => unknown): HTMLElement {
  const made = Object.assign(document.createElement('button'), { type: 'button', textContent: text });
  made.addEventListener('click', press);

  return made;
}

/** What was written in a field of the form. */
export function written(form: HTMLFormElement, name: string): string {
  return String(new FormData(form).get(name) ?? '').trim();
}
