/** Who has signed in on this device. */
export interface Entrance {
  readonly user: string;
  readonly token: string;
}

const KEY = 'entrance';

/** It is known without a connection too: by it the client finds what is kept on the device. */
export function entrance(): Entrance | null {
  const kept = localStorage.getItem(KEY);

  return kept === null ? null : JSON.parse(kept) as Entrance;
}

export async function sendCode(address: string): Promise<string> {
  return (await ask<{ id: string }>('/sign-in/code', { address })).id;
}

export async function enter(id: string, code: string): Promise<void> {
  localStorage.setItem(KEY, JSON.stringify(await ask<Entrance>('/sign-in', { id, code })));
}

/** The device forgets the token at once. The server forgets it too, if it can be reached. */
export async function leave({ token }: Entrance): Promise<void> {
  localStorage.removeItem(KEY);
  await fetch('/sign-out', { method: 'POST', headers: { Authorization: `Bearer ${token}` } }).catch(() => undefined);
}

async function ask<T>(address: string, body: object): Promise<T> {
  const response = await fetch(address, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
    .catch(() => { throw new Error('There is no connection.'); });

  if (!response.ok) {
    const problem = await response.json().catch(() => ({})) as { detail?: string; errors?: readonly { detail: string }[] };

    throw new Error(problem.errors?.[0]?.detail ?? problem.detail ?? 'The server does not answer. Try again later.');
  }

  return await response.json() as T;
}
