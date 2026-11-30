import AppKit

let navy = NSColor(calibratedRed: 0.10, green: 0.20, blue: 0.34, alpha: 1)
let blue = NSColor(calibratedRed: 0.89, green: 0.94, blue: 0.98, alpha: 1)
let teal = NSColor(calibratedRed: 0.87, green: 0.95, blue: 0.92, alpha: 1)
let violet = NSColor(calibratedRed: 0.92, green: 0.88, blue: 0.99, alpha: 1)
let amber = NSColor(calibratedRed: 1.00, green: 0.93, blue: 0.77, alpha: 1)
let coral = NSColor(calibratedRed: 1.00, green: 0.88, blue: 0.83, alpha: 1)
let sky = NSColor(calibratedRed: 0.84, green: 0.92, blue: 1.00, alpha: 1)
let ink = NSColor(calibratedWhite: 0.12, alpha: 1)
let muted = NSColor(calibratedWhite: 0.42, alpha: 1)
let outDir = URL(fileURLWithPath: CommandLine.arguments[1], isDirectory: true)

func canvas(_ name: String, _ w: CGFloat, _ h: CGFloat, _ draw: () -> Void) {
    let image = NSImage(size: NSSize(width: w, height: h))
    image.lockFocus()
    NSColor.white.setFill(); NSRect(x: 0, y: 0, width: w, height: h).fill()
    draw()
    image.unlockFocus()
    let rep = NSBitmapImageRep(data: image.tiffRepresentation!)!
    try! rep.representation(using: .png, properties: [:])!.write(to: outDir.appendingPathComponent(name), options: .atomic)
    try! rep.representation(using: .jpeg, properties: [.compressionFactor: 0.94])!.write(to: outDir.appendingPathComponent(name.replacingOccurrences(of: ".png", with: ".jpg")), options: .atomic)
}
func box(_ rect: NSRect, _ title: String, _ subtitle: String = "", fill: NSColor = blue, size: CGFloat = 22) {
    let path = NSBezierPath(roundedRect: rect, xRadius: 16, yRadius: 16)
    fill.setFill(); path.fill(); navy.setStroke(); path.lineWidth = 3; path.stroke()
    let titleFont = NSFont.boldSystemFont(ofSize: size)
    let titleSize = title.size(withAttributes: [.font: titleFont])
    title.draw(at: NSPoint(x: rect.midX - titleSize.width / 2, y: rect.midY + (subtitle.isEmpty ? -titleSize.height/2 : 2)), withAttributes: [.font: titleFont, .foregroundColor: ink])
    if !subtitle.isEmpty {
        let font = NSFont.systemFont(ofSize: size * 0.72)
        let subSize = subtitle.size(withAttributes: [.font: font])
        subtitle.draw(at: NSPoint(x: rect.midX - subSize.width / 2, y: rect.midY - 25), withAttributes: [.font: font, .foregroundColor: muted])
    }
}
func arrow(_ x1: CGFloat, _ y1: CGFloat, _ x2: CGFloat, _ y2: CGFloat) {
    let p = NSBezierPath(); p.move(to: NSPoint(x: x1, y: y1)); p.line(to: NSPoint(x: x2, y: y2))
    navy.setStroke(); p.lineWidth = 4; p.stroke()
    let angle = atan2(y2-y1, x2-x1), len: CGFloat = 14
    let tip = NSPoint(x: x2, y: y2)
    let a = NSPoint(x: x2 - len*cos(angle-0.48), y: y2 - len*sin(angle-0.48))
    let b = NSPoint(x: x2 - len*cos(angle+0.48), y: y2 - len*sin(angle+0.48))
    let head = NSBezierPath(); head.move(to: tip); head.line(to: a); head.line(to: b); head.close()
    navy.setFill(); head.fill()
}
func polyArrow(_ points: [NSPoint]) {
    guard points.count > 1 else { return }
    let path=NSBezierPath(); path.move(to:points[0]); for point in points.dropFirst() { path.line(to:point) }
    navy.setStroke(); path.lineWidth=4; path.stroke()
    let p=points[points.count-2], q=points[points.count-1], angle=atan2(q.y-p.y,q.x-p.x), len:CGFloat=14
    let a=NSPoint(x:q.x-len*cos(angle-0.48),y:q.y-len*sin(angle-0.48)); let b=NSPoint(x:q.x-len*cos(angle+0.48),y:q.y-len*sin(angle+0.48))
    let head=NSBezierPath(); head.move(to:q); head.line(to:a); head.line(to:b); head.close(); navy.setFill(); head.fill()
}
func label(_ text: String, _ x: CGFloat, _ y: CGFloat) {
    text.draw(at: NSPoint(x: x, y: y), withAttributes: [.font: NSFont.systemFont(ofSize: 18), .foregroundColor: muted])
}

canvas("system_architecture.png", 1400, 560) {
    box(NSRect(x: 40,y: 215,width:250,height:130), "Browser", "Buyer / Seller / Admin", fill: teal)
    box(NSRect(x: 400,y: 215,width:250,height:130), "Laravel Routes", "routes/web.php", fill: sky)
    box(NSRect(x: 760,y: 215,width:260,height:130), "Controllers + Middleware", "role checks and validation", fill: amber, size: 21)
    box(NSRect(x: 1120,y: 215,width:240,height:130), "Models + Database", "users, books, purchases", fill: violet, size: 21)
    arrow(290,280,400,280); arrow(650,280,760,280); arrow(1020,280,1120,280)
    label("HTTP request",315,370); label("route",683,370); label("read / write",1023,370)
    label("Blade, redirect, file, or JSON response returns to the browser",340,70)
    arrow(1140,105,180,105)
}

canvas("buyer_flow.png", 1200, 1030) {
    let x: CGFloat = 180, w: CGFloat = 840, h: CGFloat = 82
    let ys: [CGFloat] = [860,735,610,485,360,235,110]
    let names = ["Open bookstore", "Browse approved books", "Sign in or register", "Choose book and submit checkout", "Server validates price, payment, ownership, and stock", "Create purchase; reserve physical stock", "Library: open eligible PDF or track delivery"]
    let fills=[teal,sky,violet,amber,coral,teal,NSColor(calibratedRed:0.80,green:0.94,blue:0.82,alpha:1)]
    for i in names.indices { box(NSRect(x:x,y:ys[i],width:w,height:h), names[i], fill: fills[i], size: 22); if i < names.count-1 { arrow(600,ys[i],600,ys[i+1]+h) } }
}

canvas("seller_admin_flow.png", 1200, 1120) {
    let x: CGFloat = 180, w: CGFloat = 840, h: CGFloat = 82
    let ys: [CGFloat] = [960,825,690,555]
    let names = ["Seller signs in", "Submit or edit book listing", "Listing waits for admin review", "Admin reviews listing"]
    let fills=[teal,sky,amber,blue]
    for i in names.indices { box(NSRect(x:x,y:ys[i],width:w,height:h), names[i], fill: fills[i]) }
    box(NSRect(x:40,y:170,width:500,height:100), "Rejected: seller may revise", fill: coral, size: 21)
    box(NSRect(x:660,y:170,width:500,height:100), "Approved: publish in catalogue", fill: NSColor(calibratedRed:0.80,green:0.94,blue:0.82,alpha:1), size: 21)
    let diamond = NSBezierPath(); diamond.move(to:NSPoint(x:600,y:535)); diamond.line(to:NSPoint(x:760,y:460)); diamond.line(to:NSPoint(x:600,y:385)); diamond.line(to:NSPoint(x:440,y:460)); diamond.close()
    amber.setFill(); diamond.fill(); navy.setStroke(); diamond.lineWidth=3; diamond.stroke()
    let decision = "Approved?"; let dsz = decision.size(withAttributes:[.font:NSFont.boldSystemFont(ofSize:22)])
    decision.draw(at:NSPoint(x:600-dsz.width/2,y:450),withAttributes:[.font:NSFont.boldSystemFont(ofSize:22),.foregroundColor:ink])
    arrow(600,960,600,907); arrow(600,825,600,772); arrow(600,690,600,637); arrow(600,555,600,535)
    arrow(520,400,440,270); label("No",445,330)
    arrow(680,400,760,270); label("Yes",730,330)
}

canvas("database_erd.png", 1400, 820) {
    box(NSRect(x:40,y:520,width:330,height:210), "USERS", "PK id | role | email", fill: teal, size: 26)
    box(NSRect(x:535,y:520,width:330,height:210), "BOOKS", "PK id | FK seller_id | FK category_id", fill: sky, size: 23)
    box(NSRect(x:1030,y:520,width:330,height:210), "CATEGORIES", "PK id | unique name", fill: violet, size: 25)
    box(NSRect(x:535,y:100,width:330,height:220), "PURCHASES", "PK id | FK user_id | FK book_id", fill: amber, size: 23)
    arrow(370,625,535,625); label("seller_id  1 : N",390,655)
    arrow(1030,570,865,570); label("category_id  1 : N",875,600)
    arrow(270,520,565,320); label("user_id  1 : N",320,405)
    arrow(700,520,700,320); label("book_id  1 : N",715,390)
    polyArrow([NSPoint(x:80,y:520),NSPoint(x:80,y:140),NSPoint(x:535,y:140),NSPoint(x:535,y:185)])
    label("cancellation_reviewed_by (optional)",90,105)
}

canvas("context_dfd.png", 1400, 700) {
    box(NSRect(x:35,y:390,width:290,height:150), "BUYER", "search, purchase, track", fill:teal, size:26)
    box(NSRect(x:35,y:145,width:290,height:150), "SELLER", "list books, fulfill orders", fill:sky, size:25)
    box(NSRect(x:1075,y:270,width:290,height:160), "ADMIN", "review and manage", fill:violet, size:26)
    box(NSRect(x:480,y:270,width:440,height:190), "BIAKI BOOK STORE", "catalogue, checkout, order records", fill:amber, size:28)
    arrow(325,480,480,410); label("search / order",335,458)
    arrow(480,330,325,420); label("catalogue / status",332,340)
    arrow(325,220,480,310); label("listing / fulfillment",334,258)
    arrow(480,290,325,180); label("books / orders",350,185)
    arrow(1075,370,920,380); label("review actions",930,410)
    arrow(920,330,1075,320); label("dashboard / records",930,280)
}

canvas("level1_dfd.png", 1400, 1160) {
    let ys:[CGFloat]=[1010,830,650,470,290,110]
    let processes=["1.0 Authentication","2.0 Catalogue and review","3.0 Purchase and pricing","4.0 Delivery and cancellation","5.0 Administration","6.0 File handling"]
    let details=["register / sign in","search / submit / approve","calculate / reserve / record","track / collect / review","manage marketplace records","upload cover / serve private PDF"]
    let stores=["D1 USERS","D2 BOOKS + CATEGORIES","D2 BOOKS + D3 PURCHASES","D2 BOOKS + D3 PURCHASES","D1 USERS + D2 BOOKS + D3 PURCHASES","D4 FILE STORAGE"]
    let storeDetails=["accounts and roles","listing data and stock","book price/stock + purchase record","delivery state and cancellation data","admin reads and manages records","public covers / private PDFs"]
    let storeFill=NSColor(calibratedRed:0.95,green:0.93,blue:0.84,alpha:1)
    for i in processes.indices {
        box(NSRect(x:45,y:ys[i],width:540,height:112),processes[i],details[i],fill:[teal,sky,amber,coral,violet,blue][i],size:22)
        box(NSRect(x:850,y:ys[i],width:500,height:112),stores[i],storeDetails[i],fill:storeFill,size:21)
        arrow(585,ys[i]+62,850,ys[i]+62)
        arrow(850,ys[i]+42,585,ys[i]+42)
    }
    label("Each row shows a process and the data it reads or updates.",330,35)
}

canvas("purchase_lifecycle.png", 1400, 760) {
    label("PDF BOOK PURCHASE",70,650)
    box(NSRect(x:50,y:480,width:285,height:120),"Approved PDF","book is available",fill:teal,size:23)
    box(NSRect(x:390,y:480,width:285,height:120),"Prepaid demo","server calculates GST",fill:amber,size:23)
    box(NSRect(x:730,y:480,width:285,height:120),"Paid purchase","status saved in app",fill:sky,size:23)
    box(NSRect(x:1070,y:480,width:285,height:120),"Buyer Library","authorized PDF access",fill:violet,size:23)
    arrow(335,540,390,540); arrow(675,540,730,540); arrow(1015,540,1070,540)
    label("PHYSICAL BOOK PURCHASE",70,335)
    box(NSRect(x:50,y:145,width:285,height:125),"Approved physical","check current stock",fill:teal,size:22)
    box(NSRect(x:390,y:145,width:285,height:125),"Reserve quantity","row lock + transaction",fill:amber,size:22)
    box(NSRect(x:730,y:145,width:285,height:125),"Prepaid: paid | COD: pending","delivery details + tracking",fill:sky,size:19)
    box(NSRect(x:1070,y:145,width:285,height:125),"Delivery and collection","seller updates status",fill:violet,size:21)
    arrow(335,205,390,205); arrow(675,205,730,205); arrow(1015,205,1070,205)
}

canvas("cancellation_flow.png", 1400, 1260) {
    box(NSRect(x:400,y:1110,width:600,height:100),"Buyer requests cancellation","eligible physical order before delivery",fill:teal,size:22)
    box(NSRect(x:400,y:950,width:600,height:100),"Seller reviews request","delivery/payment actions pause",fill:sky,size:22)
    let d1=NSBezierPath(); d1.move(to:NSPoint(x:700,y:900)); d1.line(to:NSPoint(x:850,y:830)); d1.line(to:NSPoint(x:700,y:760)); d1.line(to:NSPoint(x:550,y:830)); d1.close(); amber.setFill(); d1.fill(); navy.setStroke(); d1.lineWidth=3; d1.stroke()
    let t1="Approve?"; let ts1=t1.size(withAttributes:[.font:NSFont.boldSystemFont(ofSize:22)]); t1.draw(at:NSPoint(x:700-ts1.width/2,y:820),withAttributes:[.font:NSFont.boldSystemFont(ofSize:22),.foregroundColor:ink])
    box(NSRect(x:20,y:680,width:420,height:110),"Rejected","response saved; order can resume",fill:coral,size:20)
    let d2=NSBezierPath(); d2.move(to:NSPoint(x:1080,y:900)); d2.line(to:NSPoint(x:1210,y:830)); d2.line(to:NSPoint(x:1080,y:760)); d2.line(to:NSPoint(x:950,y:830)); d2.close(); violet.setFill(); d2.fill(); navy.setStroke(); d2.lineWidth=3; d2.stroke()
    let t2="Shipped?"; let ts2=t2.size(withAttributes:[.font:NSFont.boldSystemFont(ofSize:20)]); t2.draw(at:NSPoint(x:1080-ts2.width/2,y:820),withAttributes:[.font:NSFont.boldSystemFont(ofSize:20),.foregroundColor:ink])
    box(NSRect(x:520,y:630,width:390,height:110),"Not shipped","return reserved stock once",fill:teal,size:20)
    box(NSRect(x:970,y:630,width:400,height:110),"Already shipped","intercept / return shipment first",fill:amber,size:19)
    arrow(700,1110,700,1050); arrow(700,950,700,900)
    arrow(550,830,440,790); label("No",475,845)
    arrow(850,830,950,830); label("Yes",885,850)
    arrow(1020,760,850,740); label("No",910,770)
    arrow(1140,760,1160,740); label("Yes",1160,770)
    box(NSRect(x:390,y:390,width:620,height:110),"Resolve order reservation","shipped stock is not auto-restocked",fill:blue,size:21)
    arrow(700,630,700,500); arrow(1170,630,900,500)
    let d3=NSBezierPath(); d3.move(to:NSPoint(x:700,y:350)); d3.line(to:NSPoint(x:850,y:280)); d3.line(to:NSPoint(x:700,y:210)); d3.line(to:NSPoint(x:550,y:280)); d3.close(); amber.setFill(); d3.fill(); navy.setStroke(); d3.lineWidth=3; d3.stroke()
    let t3="Payment state?"; let ts3=t3.size(withAttributes:[.font:NSFont.boldSystemFont(ofSize:19)]); t3.draw(at:NSPoint(x:700-ts3.width/2,y:270),withAttributes:[.font:NSFont.boldSystemFont(ofSize:19),.foregroundColor:ink])
    box(NSRect(x:120,y:35,width:500,height:105),"Paid purchase -> refunded state","application record only",fill:violet,size:20)
    box(NSRect(x:780,y:35,width:500,height:105),"Unpaid COD -> cancelled","no refund recorded",fill:coral,size:20)
    arrow(550,280,370,140); label("Paid",390,230)
    arrow(850,280,1030,140); label("Unpaid COD",890,230)
}
