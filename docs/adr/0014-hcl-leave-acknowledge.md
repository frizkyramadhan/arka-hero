# HCL Leave Acknowledge sits after regular leave approval

Manager and Director leave already ends with a Director (or a peer Director). The company still needs one person, the HCL Director, to acknowledge every such leave before it is final. Replacing the Director step would remove the line approval. A notification would not stop the leave. Some named people are exempt, and a leave already submitted keeps the decision made at submit time.

HCL Leave Acknowledge is an extra last step on a new leave whose applicant user is assigned to the Management department. Employee level is not the test. One user holds the `hcl-director` role. The role `hcl-acknowledge-exempt` is not used: users outside Management simply do not get the step. The applicant who holds HCL Director does not acknowledge their own leave. The step is not part of the selectable approver list. Stale-leave auto-approval may finish the regular steps and must not finish this one. Leave cancellation stays with HR.
