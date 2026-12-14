# A role is held on the account, not per company

The catalog of roles and permissions is shared. Holding a role sits on the user and applies in every company that user may enter. An existing ARKA account keeps its roles; granting Adikara is only a company grant. An Adikara employee's own login uses the existing `user` role and a grant to Adikara alone. No role is copied per company. HCL Director stays one holder for the whole system, and that holder acknowledges Management leave in whichever company is active.

## Considered options

- A separate role membership per company: rejected. Systems is one catalog, and the same account should not be HCL Director in one company and a different holder in another.
