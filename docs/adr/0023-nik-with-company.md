# A NIK is read together with its Company

A NIK names an employee only inside one Company. The workforce API and every other NIK lookup name the company. A request that omits the company uses the account's last Active Company, and it may name another company only when the account may enter that company. An account that has never had an Active Company is refused until the request names one.

## Considered options

- Keep NIK unique across the whole system so a lookup needs no company: rejected. The same digits in two companies are two employees.
