# A session works in one Active Company

A user account may be granted more than one Company. Every screen, including an administrator's, works in exactly one Active Company. Switching is explicit. Lists, employee pickers, and number issuance never combine two companies. Login returns to the last Active Company. `users.employee_id` stays a single link to at most one employee. The account acts as that employee only when the active company is that employee's company, and can still administer another company where it has no employee.

## Considered options

- One account per company: rejected. The same person operates ARKA and Adikara from one account.
- A combined grid for administrators: rejected. That grid is the mixing this separation exists to prevent.
