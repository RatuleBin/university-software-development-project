#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <ctype.h>
#include "sqlite_abi.h"

#define COUNT(a) (sizeof(a)/sizeof((a)[0]))
typedef struct { const char *label, *type; } Field;
typedef struct {
    const char *path, *title, *description, *select_sql, *save_sql;
    int restricted;
    size_t inputs, columns;
    Field fields[6];
} Module;
static const Module modules[] = {
    {"/students", "Student Directory", "Class-wise student records.",
     "SELECT roll,name,year,section FROM students ORDER BY year,section,roll",
     "INSERT INTO students VALUES(?,?,?,?) ON CONFLICT(roll) DO UPDATE SET name=excluded.name,year=excluded.year,section=excluded.section",
     1,4,4,{{"Roll","text"},{"Name","text"},{"Year","number"},{"Section","text"}}},
    {"/attendance", "Attendance Register", "Daily present, late and absent records.",
     "SELECT roll,day,status FROM attendance ORDER BY day DESC,roll",
     "INSERT INTO attendance VALUES(?,?,?) ON CONFLICT(roll,day) DO UPDATE SET status=excluded.status",
     1,3,3,{{"Roll","text"},{"Date","date"},{"Status","status"}}},
    {"/marks", "Marks & Results", "Subject-wise internal and external marks.",
     "SELECT roll,subject,internal,external,internal+external FROM marks ORDER BY subject,roll",
     "INSERT INTO marks VALUES(?,?,?,?) ON CONFLICT(roll,subject) DO UPDATE SET internal=excluded.internal,external=excluded.external",
     1,4,5,{{"Roll","text"},{"Subject","text"},{"Internal (0–40)","number"},{"External (0–60)","number"},{"Total",""}}},
    {"/timetable", "Timetable", "Weekly class schedule.",
     "SELECT class,day,period,subject,room FROM timetable ORDER BY class,CASE day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END,period",
     "INSERT INTO timetable VALUES(?,?,?,?,?) ON CONFLICT(class,day,period) DO UPDATE SET subject=excluded.subject,room=excluded.room",
     0,5,5,{{"Class","text"},{"Day","weekday"},{"Period","number"},{"Subject","text"},{"Room","text"}}},
    {"/notices", "Notice Board", "Circulars published by the department office.",
     "SELECT title,body,published FROM notices ORDER BY id DESC",
     "INSERT INTO notices(title,body) VALUES(?,?)",
     0,2,3,{{"Title","text"},{"Notice","textarea"},{"Published",""}}},
    {"/fees", "Fee Ledger", "Term-wise fee demand, payments and balances in taka.",
     "SELECT roll,term,demand,paid,demand-paid FROM fees ORDER BY term,roll",
     "INSERT INTO fees VALUES(?,?,?,?) ON CONFLICT(roll,term) DO UPDATE SET demand=excluded.demand,paid=excluded.paid",
     1,4,5,{{"Roll","text"},{"Term","text"},{"Demand (৳)","number"},{"Paid (৳)","number"},{"Balance (৳)",""}}}
};

static const char *env(const char *name) {
    const char *s = getenv(name);
    return s ? s : "";
}
static void html(const char *s) {
    for (; s && *s; ++s) switch (*s) {
    case '&': fputs("&amp;",stdout); break;
    case '<': fputs("&lt;",stdout); break;
    case '>': fputs("&gt;",stdout); break;
    case '"': fputs("&quot;",stdout); break;
    case '\'': fputs("&#39;",stdout); break;
    default: putchar((unsigned char)*s);
    }
}
static void head(const char *status, const char *title, const char *path, int manager) {
    printf("Status: %s\nContent-Type: text/html; charset=utf-8\n\n<!doctype html><html lang=\"en\"><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>",status);
    html(title);
    puts(" · CityU CSE</title><link rel=\"stylesheet\" href=\"/assets/css/app.css\"><link rel=\"stylesheet\" href=\"/assets/css/branding.css\"><body class=\"cse-body\"><header class=\"cse-topbar\"><div class=\"cse-container cse-topbar__inner\"><a class=\"cse-brand\" href=\"/\"><span class=\"cse-brand__mark cse-brand__mark--logo\"><img src=\"/assets/images/city-university-bangladesh.png\" alt=\"City University Bangladesh\" width=\"259\" height=\"194\"></span><span class=\"cse-brand__text\"><strong>City University Bangladesh</strong><small>CSE · Student Portal</small></span></a><nav class=\"cse-nav\" aria-label=\"Department\">");
    printf("<a class=\"cse-nav__link%s\" href=\"/\">Home</a>", !strcmp(path,"/") ? " is-active" : "");
    for (size_t i=0;i<COUNT(modules);i++) {
        printf("<a class=\"cse-nav__link%s\" href=\"%s\">",!strcmp(path,modules[i].path)?" is-active":"",modules[i].path);
        html(modules[i].title); puts("</a>");
    }
    printf("</nav><div class=\"cse-topbar__actions\"><a class=\"cse-btn cse-btn--ghost cse-btn--sm\" href=\"/coordinator\">%s</a></div></div></header><main class=\"cse-main\"><div class=\"cse-container\">",manager?"Coordinator dashboard":"Coordinator login");
}
static void foot(void) {
    puts("</div></main><footer class=\"cse-footer\"><div class=\"cse-container cse-footer__inner\"><p>City University Bangladesh · Department of Computer Science &amp; Engineering</p><p>CSE student and academic management portal.</p></div></footer></body></html>");
}
static void heading(const char *title,const char *desc) {
    puts("<div class=\"cse-page-head\"><div><p class=\"cse-eyebrow\">City University Bangladesh · CSE</p><h1>");
    html(title); puts("</h1><p>"); html(desc); puts("</p></div></div>");
}
static void error(const char *status,const char *message) {
    head(status,"Portal", "",0); heading("Portal",message); foot();
}
static int hex(unsigned char c) {
    if (c>='0' && c<='9') return c-'0';
    c=(unsigned char)tolower(c);
    return c>='a' && c<='f' ? c-'a'+10 : -1;
}
static int decode(char *s) {
    char *out=s;
    for (;*s;s++) {
        unsigned char c=(unsigned char)*s;
        if (c=='%') {
            if (!s[1] || !s[2] || hex(s[1])<0 || hex(s[2])<0) return 0;
            c=(unsigned char)(16*hex(s[1])+hex(s[2])); s+=2;
        } else if (c=='+') c=' ';
        if (!c) return 0;
        *out++=(char)c;
    }
    *out=0; return 1;
}
static int date_valid(const char *s) {
    if (strlen(s)!=10 || s[4]!='-' || s[7]!='-') return 0;
    for (int i=0;i<10;i++) if(i!=4 && i!=7 && !isdigit((unsigned char)s[i])) return 0;
    int y=atoi(s), m=atoi(s+5), d=atoi(s+8);
    const int days[]={31,28,31,30,31,30,31,31,30,31,30,31};
    return y>0 && m>=1 && m<=12 && d>=1 && d<=days[m-1]+(m==2 && y%4==0 && (y%100!=0 || y%400==0));
}
static int save(sqlite3 *db,const Module *m) {
    char body[16385], *values[6]={0}, *token=NULL;
    size_t n=fread(body,1,sizeof(body),stdin);
    if (!n || n>=sizeof(body) || memchr(body,0,n)) return 0;
    body[n]=0;
    for (char *p=body; p;) {
        char *next=strchr(p,'&'); if(next) *next++=0;
        char *v=strchr(p,'='); if(!v) return 0; *v++=0;
        if (!decode(v)) return 0;
        if (!strcmp(p,"csrf") && !token) token=v;
        else if(strlen(p)==2 && p[0]=='f' && p[1]>='0' && (size_t)(p[1]-'0')<m->inputs && !values[p[1]-'0']) values[p[1]-'0']=v;
        else return 0;
        p=next;
    }
    if (!token || !*env("PORTAL_CSRF") || strcmp(token,env("PORTAL_CSRF"))) return -1;
    for (size_t i=0;i<m->inputs;i++) {
        const char *v=values[i], *type=m->fields[i].type;
        if (!v || !v[strspn(v," \t\r\n")] || strlen(v)>(!strcmp(type,"textarea")?4000u:120u)) return 0;
        if (!strcmp(type,"number") && (strlen(v)>9 || v[strspn(v,"0123456789")])) return 0;
        if (!strcmp(type,"date") && !date_valid(v)) return 0;
    }
    sqlite3_stmt *q=NULL;
    if(sqlite3_prepare_v2(db,m->save_sql,-1,&q,NULL)!=SQLITE_OK) return -2;
    int rc=SQLITE_OK;
    for (size_t i=0;i<m->inputs && rc==SQLITE_OK;i++) rc=sqlite3_bind_text(q,(int)i+1,values[i],-1,NULL);
    if(rc==SQLITE_OK) rc=sqlite3_step(q);
    sqlite3_finalize(q);
    return rc==SQLITE_DONE ? 1 : (rc==19 ? 0 : -2);
}
static void form(const Module *m) {
    printf("<section class=\"cse-card\"><div class=\"cse-card__head\"><h2>%s</h2></div><form class=\"cse-form-grid\" method=\"post\" action=\"%s\"><input type=\"hidden\" name=\"csrf\" value=\"",!strcmp(m->path,"/notices")?"Publish a notice":"Add or update a record",m->path);
    html(env("PORTAL_CSRF")); puts("\">");
    for(size_t i=0;i<m->inputs;i++) {
        const char *type=m->fields[i].type;
        puts("<label class=\"cse-field\"><span class=\"cse-label\">"); html(m->fields[i].label); puts("</span>");
        if (!strcmp(type,"textarea")) printf("<textarea class=\"cse-input\" required maxlength=\"4000\" name=\"f%zu\"></textarea>",i);
        else if (!strcmp(type,"status") || !strcmp(type,"weekday")) {
            printf("<select class=\"cse-input\" required name=\"f%zu\">%s</select>",i,!strcmp(type,"status")?
                   "<option>Present</option><option>Late</option><option>Absent</option>":
                   "<option>Monday</option><option>Tuesday</option><option>Wednesday</option><option>Thursday</option><option>Friday</option><option>Saturday</option><option>Sunday</option>");
        } else printf("<input class=\"cse-input\" required type=\"%s\" name=\"f%zu\" maxlength=\"120\">",type,i);
        puts("</label>");
    }
    puts("<div><button class=\"cse-btn cse-btn--primary\">Save</button></div></form></section>");
}
static void records(sqlite3_stmt *q,const Module *m) {
    puts("<section class=\"cse-card\"><div class=\"cse-table-wrap\"><table class=\"cse-table\"><thead><tr>");
    for(size_t i=0;i<m->columns;i++) {puts("<th scope=\"col\">");html(m->fields[i].label);puts("</th>");}
    puts("</tr></thead><tbody>");
    int rc, any=0;
    while((rc=sqlite3_step(q))==SQLITE_ROW) {
        any=1; puts("<tr>");
        for(size_t i=0;i<m->columns;i++) {fputs("<td>",stdout);html((const char *)sqlite3_column_text(q,(int)i));puts("</td>");}
        puts("</tr>");
    }
    if(rc!=SQLITE_DONE || !any) printf("<tr><td colspan=\"%zu\">%s</td></tr>",m->columns,rc!=SQLITE_DONE?"Records could not be loaded.":"No records yet.");
    puts("</tbody></table></div></section>");
}
static void home(sqlite3 *db,int dashboard,int manager) {
    const char *title=dashboard?"Coordinator dashboard":"CSE Student Portal";
    head("200 OK",title,dashboard?"/coordinator":"/",manager);
    heading(title,"Manage students, attendance, marks, timetable, notices and fees from one place.");
    if(dashboard) {
        static const char *labels[]={"Students","Attendance records","Marks records","Outstanding fees (৳)"};
        sqlite3_stmt *stats=NULL;
        if(sqlite3_prepare_v2(db,"SELECT (SELECT count(*) FROM students),(SELECT count(*) FROM attendance),(SELECT count(*) FROM marks),(SELECT coalesce(sum(demand-paid),0) FROM fees)",-1,&stats,NULL)==SQLITE_OK && sqlite3_step(stats)==SQLITE_ROW) {
            puts("<div class=\"cse-grid cse-grid--4\" aria-label=\"Department summary\">");
            for(size_t i=0;i<COUNT(labels);i++) {
                puts("<div class=\"cse-card cse-stat\"><p class=\"cse-stat__label\">");html(labels[i]);
                puts("</p><p class=\"cse-stat__value\">");html((const char *)sqlite3_column_text(stats,(int)i));puts("</p></div>");
            }
            puts("</div>");
        }
        sqlite3_finalize(stats);
    }
    if(!manager) puts("<div class=\"cse-alert cse-alert--emerald\">You are viewing the public page. <a href=\"/coordinator\">Sign in as a coordinator</a> to access private records.</div>");
    puts("<div class=\"cse-grid cse-grid--2 cse-grid--sidebar\"><section class=\"cse-card\"><div class=\"cse-card__head\"><h2>Portal modules</h2></div><ul class=\"cse-list\">");
    for(size_t i=0;i<COUNT(modules);i++) {
        const Module *m=&modules[i];
        puts("<li><div class=\"cse-list__row\"><div><p class=\"cse-list__title\">");html(m->title);
        puts("</p><p class=\"cse-list__meta\">");html(m->description);
        if(m->restricted && !manager) puts(" · Coordinator sign-in required");
        printf("</p></div><a class=\"cse-card__link\" href=\"%s\">Open &rarr;</a></div></li>",m->path);
    }
    puts("</ul></section><section class=\"cse-card\"><div class=\"cse-card__head\"><h2>Recent notices</h2></div><ul class=\"cse-list\">");
    sqlite3_stmt *q=NULL;
    if(sqlite3_prepare_v2(db,"SELECT title,published FROM notices ORDER BY id DESC LIMIT 4",-1,&q,NULL)==SQLITE_OK) {
        int any=0;
        while(sqlite3_step(q)==SQLITE_ROW) {
            any=1; puts("<li><p class=\"cse-list__title\">");html((const char *)sqlite3_column_text(q,0));
            puts("</p><p class=\"cse-list__meta\">");html((const char *)sqlite3_column_text(q,1));puts("</p></li>");
        }
        if(!any) puts("<li>No notices yet.</li>");
    }
    sqlite3_finalize(q); puts("</ul></section></div>"); foot();
}
int main(void) {
    const char *path=env("PATH_INFO"), *method=env("REQUEST_METHOD");
    int manager=!strcmp(env("REMOTE_USER"),"coordinator"), post=!strcmp(method,"POST");
    int dashboard=!strcmp(path,"/coordinator"), landing=!strcmp(path,"/");
    const Module *mod=NULL;
    for(size_t i=0;i<COUNT(modules);i++) if(!strcmp(path,modules[i].path)) mod=&modules[i];
    if(!mod && !dashboard && !landing) {error("404 Not Found","Page not found.");return 0;}
    if ((dashboard || post || (mod && mod->restricted)) && !manager) {
        puts("Status: 401 Unauthorized\nWWW-Authenticate: Basic realm=\"CityU coordinator\"\nContent-Type: text/plain; charset=utf-8\n\nCoordinator sign-in required."); return 0;
    }
    if((post && !mod) || (!post && strcmp(method,"GET"))) {error("405 Method Not Allowed","Method not allowed."); return 0;}
    sqlite3 *db=NULL;
    if(!*env("PORTAL_DB") || sqlite3_open(env("PORTAL_DB"),&db)!=SQLITE_OK ||
       sqlite3_busy_timeout(db,3000)!=SQLITE_OK || sqlite3_exec(db,"PRAGMA foreign_keys=ON",NULL,NULL,NULL)!=SQLITE_OK) {
        if(db) sqlite3_close(db);
        error("500 Internal Server Error","Database unavailable."); return 0;
    }
    if(post) {
        int result=save(db,mod);
        if(result==1) printf("Status: 303 See Other\nLocation: %s\n\n",mod->path);
        else if(result==-1) error("403 Forbidden","Invalid form token. Reload the form and try again.");
        else if(result==-2) error("500 Internal Server Error","The record could not be saved.");
        else error("400 Bad Request","Invalid record. Check field values and verify that the student roll exists.");
    } else if(mod) {
        sqlite3_stmt *q=NULL;
        if(sqlite3_prepare_v2(db,mod->select_sql,-1,&q,NULL)!=SQLITE_OK) error("500 Internal Server Error","Records could not be loaded.");
        else {
            head("200 OK",mod->title,path,manager);heading(mod->title,mod->description);
            puts("<div class=\"cse-stack\">");if(manager) form(mod);records(q,mod);puts("</div>");foot();
        }
        sqlite3_finalize(q);
    } else home(db,dashboard,manager);
    sqlite3_close(db);
    return 0;
}
