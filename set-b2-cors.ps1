$json = Get-Content -Raw "b2_cors.json"
b2 bucket update sidequestproto allPublic --cors-rules $json