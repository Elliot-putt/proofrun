## Your answer

End your final message with exactly one fenced json block in this shape, with nothing after it:

```json
{
  "verdict": "passed | failed | skipped | could_not_test",
  "summary": "One or two plain sentences.",
  "steps": [
    {"title": "What was checked", "status": "passed | failed | skipped", "detail": "What happened, with exact error text on failure", "screenshot": "file-name.png or null"}
  ]
}
```
