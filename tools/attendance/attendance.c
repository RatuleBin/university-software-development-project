/* Offline reader for the WordPress attendance status export. */
#include <stdio.h>
#include <string.h>

int main(int argc, char **argv)
{
    const char *statuses[] = {"present", "late", "absent", "unmarked"};
    unsigned long long counts[4] = {0};
    unsigned long long line = 1;
    char status[16];
    size_t length = 0;
    int ch;
    if (argc != 2) {
        fprintf(stderr, "Usage: %s attendance-status.txt\n", argv[0]);
        return 1;
    }
    FILE *input = fopen(argv[1], "rb");
    if (!input) {
        perror(argv[1]);
        return 1;
    }
    for (;;) {
        ch = fgetc(input);
        if (ch == EOF && (ferror(input) || !length)) break;
        if (ch == '\n' || ch == EOF) {
            if (length && status[length - 1] == '\r') --length;
            status[length] = '\0';
            size_t i = 0;
            while (i < 4 && strcmp(status, statuses[i])) ++i;
            if (i == 4) goto invalid;
            ++counts[i];
            ++line;
            length = 0;
        } else {
            if (ch == '\0' || length == sizeof(status) - 1) goto invalid;
            status[length++] = (char)ch;
        }
    }
    if (ferror(input)) {
        perror(argv[1]);
        fclose(input);
        return 1;
    }
    fclose(input);
    for (size_t i = 0; i < 4; ++i) printf("%s: %llu\n", statuses[i], counts[i]);
    unsigned long long marked = counts[0] + counts[1] + counts[2];
    if (marked) printf("Attendance among marked records: %.1f%%\n", 100.0 * (counts[0] + counts[1]) / marked);
    else puts("Attendance among marked records: N/A (no marked records)");
    return 0;

invalid:
    fprintf(stderr, "Invalid attendance status on line %llu.\n", line);
    fclose(input);
    return 1;
}
