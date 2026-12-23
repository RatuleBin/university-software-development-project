CC ?= cc
CFLAGS ?= -O2 -Wall -Wextra -Wpedantic
LDLIBS ?= -l:libsqlite3.so.0

portal: portal.c sqlite_abi.h
	$(CC) $(CPPFLAGS) $(CFLAGS) -std=c11 $(LDFLAGS) -o $@ portal.c $(LDLIBS)

clean:
	rm -f portal

.PHONY: clean
