# Glossary

Company, ARKA, Adikara, Project ownership, and NIK scope: [GLOSSARY.md](../GLOSSARY.md).

Terms locked while designing employee mutation and annual leave.

| Term | Meaning |
| --- | --- |
| **DOH** | Date of Hire on an `administrations` row. Original hire / placement date. Not a transfer date. |
| **Service Start DOH** | First DOH in the current continuous service period. EOC rehire continues; other terminations reset. Used for years of service and LSL. |
| **Mutasi** | Project transfer inside one Company, without ending employment. A move to another Company is not a mutasi. Stored in `employee_mutations` as date, destination project, status, remarks. An employee may have many rows. Only **active** rows count for leave. |
| **Tanggal Acuan Cuti Tahunan** | Anniversary for Group 1 annual leave period: latest mutasi date, else Service Start DOH. |
| **Project mutasi** | Destination project on the latest mutasi. Leave entitlement settings (roster vs non-roster, eligible types) follow this project. Active administration project is synced to it. |
| **PAR mutasi** | Letter Number PAR type. Not this employment history. |

## Leave approval

**Manager**:
Employee level whose leave is approved by a **Director**.
_Avoid_: Project Manager, Division Manager, Management department

**Director**:
Employee level. Their leave is approved by another **Director**. A **Director** also approves **Manager** leave.
_Avoid_: HCL Director, Management department

**Management department**:
The shared department named Management. A user's membership there puts a new leave into **HCL Leave Acknowledge** in whichever company owns that leave.
_Avoid_: employee level Manager, employee level Director

**HCL Director**:
The single user who holds the HCL Director role for the whole system. In whichever company that user is working, they are that holder. A leave from a user in the **Management department** cannot be submitted while the role is vacant. The role does not require employee level **Director**.
_Avoid_: Director

**HCL Leave Acknowledge**:
The last step of the regular leave approval for an applicant user in the **Management department** of the company that owns the leave. Only the current **HCL Director** can complete or reject it. It is skipped when they are the applicant. Users outside that department, older requests, stale-leave auto-approval, and **leave cancellation** do not complete it.
_Avoid_: approval, FPTK acknowledge, hcl-acknowledge-exempt

**Leave cancellation**:
A request to cancel days of an approved leave. Confirmed by HR. Not an **HCL Leave Acknowledge**.
_Avoid_: HCL Leave Acknowledge
