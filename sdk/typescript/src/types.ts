import type { components } from './schema.js';

type Schemas = components['schemas'];

export type LoginRequest = Schemas['LoginRequest'];
export type AuthToken = Schemas['AuthToken'];
export type User = Schemas['User'];

/** Field name => validation messages, as returned on 422. */
export type ValidationErrors = Schemas['ValidationErrorResponse']['data'];
