import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ConnectleadComponent } from './connectlead.component';

describe('ConnectleadComponent', () => {
  let component: ConnectleadComponent;
  let fixture: ComponentFixture<ConnectleadComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ConnectleadComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ConnectleadComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
