using System.Diagnostics;
using System.IO;
using System.Security.Cryptography;
using System.Text;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Controls.Primitives;
using System.Windows.Media;
using Microsoft.Data.Sqlite;

internal static class Program
{
    private static void Require(bool ok, string message) { if (!ok) throw new InvalidOperationException(message); }
    private sealed record Item(int Id, string Name);
    [STAThread]
    public static int Main(string[] args)
    {
        var start = Stopwatch.StartNew();
        var path = Path.Combine(Path.GetTempPath(), "pz08-" + Guid.NewGuid() + ".sqlite");
        try
        {
            var builder = new SqliteConnectionStringBuilder { DataSource = path, Pooling = false };
            using (var db = new SqliteConnection(builder.ToString()))
            {
                db.Open();
                using var schema = db.CreateCommand();
                schema.CommandText = "CREATE TABLE items(id INTEGER PRIMARY KEY,name TEXT NOT NULL); CREATE TABLE outbox(id TEXT PRIMARY KEY, payload BLOB NOT NULL, nonce BLOB NOT NULL, tag BLOB NOT NULL, acknowledged INTEGER NOT NULL DEFAULT 0);";
                schema.ExecuteNonQuery();
                using var tx = db.BeginTransaction();
                using var insert = db.CreateCommand();
                insert.Transaction = tx; insert.CommandText = "INSERT INTO items VALUES($id,$name)";
                var id = insert.Parameters.Add("$id", SqliteType.Integer); var name = insert.Parameters.Add("$name", SqliteType.Text);
                for(int i=1;i<=10000;i++) { id.Value=i;name.Value="Fixture "+i;insert.ExecuteNonQuery(); }
                tx.Commit();
                var list = new List<Item>();
                using var read = db.CreateCommand(); read.CommandText="SELECT id,name FROM items ORDER BY id";
                using(var reader=read.ExecuteReader()) while(reader.Read()) list.Add(new(reader.GetInt32(0),reader.GetString(1)));
                Require(list.Count==10000,"grid seed");
                var gridWatch=Stopwatch.StartNew();
                var grid = new DataGrid { ItemsSource=list, IsReadOnly=true, EnableRowVirtualization=true, EnableColumnVirtualization=true, AutoGenerateColumns=true };
                VirtualizingPanel.SetIsVirtualizing(grid,true);
                VirtualizingPanel.SetVirtualizationMode(grid,VirtualizationMode.Recycling);
                ScrollViewer.SetCanContentScroll(grid,true);
                grid.Measure(new Size(1000,700));grid.Arrange(new Rect(0,0,1000,700));grid.UpdateLayout();
                Require(grid.Items.Count==10000 && grid.EnableRowVirtualization,"WPF grid");
                Console.WriteLine($"WPF 10000 rows measure/arrange ms={gridWatch.ElapsedMilliseconds}");
                Require(gridWatch.ElapsedMilliseconds<5000,"grid fixture threshold");
                // Synthetic encrypted payload, not encrypted SQLite database/key custody acceptance.
                byte[] key=RandomNumberGenerator.GetBytes(32), nonce=RandomNumberGenerator.GetBytes(12), plain=Encoding.UTF8.GetBytes("fixture-offline-event"), cipher=new byte[plain.Length], tag=new byte[16];
                using(var aes=new AesGcm(key,16)) aes.Encrypt(nonce,plain,cipher,tag);
                using var write=db.CreateCommand(); write.CommandText="INSERT OR IGNORE INTO outbox(id,payload,nonce,tag) VALUES('event-1',$p,$n,$t)";
                write.Parameters.AddWithValue("$p",cipher);write.Parameters.AddWithValue("$n",nonce);write.Parameters.AddWithValue("$t",tag);
                Require(write.ExecuteNonQuery()==1 && write.ExecuteNonQuery()==0,"idempotent offline event");
                db.Close();
                using var reopened=new SqliteConnection(builder.ToString());reopened.Open();
                using var pending=reopened.CreateCommand();pending.CommandText="SELECT payload,nonce,tag FROM outbox WHERE acknowledged=0";
                using(var record=pending.ExecuteReader()){
                    Require(record.Read(),"durable reconnect");
                    var output=new byte[plain.Length];
                    using var aes=new AesGcm(key,16);aes.Decrypt((byte[])record[1],(byte[])record[0],(byte[])record[2],output);
                    Require(output.SequenceEqual(plain)&&!record.Read(),"exact pending event");
                }
                using var ack=reopened.CreateCommand();ack.CommandText="UPDATE outbox SET acknowledged=1 WHERE id='event-1' AND acknowledged=0";
                Require(ack.ExecuteNonQuery()==1&&ack.ExecuteNonQuery()==0,"ack replay");
                CryptographicOperations.ZeroMemory(key);
                Console.WriteLine($"PASS WPF/SQLite durable offline replay; runtime={Environment.Version}; fixture boot/seed/grid/reconnect ms={start.ElapsedMilliseconds}");
                Require(start.ElapsedMilliseconds<30000,"desktop fixture budget");
            }
            return 0;
        }
        finally { if(File.Exists(path)) File.Delete(path); }
    }
}
